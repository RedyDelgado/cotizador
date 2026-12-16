"""Búsqueda en SEACE, solo con fuentes públicas oficiales (sin login ni captcha).

- Contrataciones menores (hasta 8 UIT): buscador público de prod6.seace.gob.pe, en tiempo real.
- Procedimientos de selección (licitaciones, concursos, subastas, comparación de precios...):
  "Oportunidades de Negocio" del SEACE (prod4.seace.gob.pe/openegocio), que lista los
  procedimientos con el registro de participantes abierto, con su cronograma y sus bases.
El buscador clásico de SEACE 3.0 (prod2) está protegido con reCAPTCHA: no se usa.

Cómo se busca una frase como "sistema de seguridad ciudadana":
- los buscadores no sirven para frases (buscan el texto exacto) y distinguen tildes;
- así que a cada fuente se le pide la raíz de la palabra más larga ("seguridad"), con y sin
  tildes, y aquí se queda solo lo que contiene TODAS las palabras de la frase, por raíz y
  sin distinguir tildes ni mayúsculas ("sistema académico" encuentra "SISTEMA DE GESTIÓN ACADÉMICA");
- una frase entre comillas exige además que las palabras vayan juntas (ver coincide()).
"""
import itertools
import json
import re
import threading
import time
import unicodedata
from concurrent.futures import ThreadPoolExecutor
from datetime import datetime, timedelta
from pathlib import Path

URL_MENORES = "https://prod6.seace.gob.pe/v1/s8uit-services/buscadorpublico/contrataciones/buscador"
FICHA_MENOR = "https://prod6.seace.gob.pe/buscador-publico/contrataciones/{}"
PORTAL_MENORES = "https://prod6.seace.gob.pe/buscador-publico/contrataciones"
URL_MAESTRAS = "https://prod6.seace.gob.pe/v1/s8uit-services/buscadorpublico/maestras"
# Oportunidades de Negocio: objeto / departamento (INEI, "08") / texto / tipo de proceso ("0" = todos).
URL_OPORTUNIDADES = ("https://prod4.seace.gob.pe:8086/api/oportunidades/codObjeto/codDepartamento/"
                     "sintesisProceso/codTipoProceso/0/{dep}/{texto}/0")
URL_FICHA_API = "https://prod4.seace.gob.pe:8086/api/oportunidades/fichaProceso/idProceso/{}"
FICHA_PROCESO = "https://prod4.seace.gob.pe/openegocio/#/ficha/idProceso/{}"
URL_BASES = "https://prod1.seace.gob.pe/SeaceWeb-PRO/SdescargarArchivoAlfresco?fileCode={}"
PORTAL_OPORTUNIDADES = "https://prod4.seace.gob.pe/openegocio/"
# Buscador de SEACE 3.0: trae valor referencial e historial, pero tiene reCAPTCHA (se usa a mano) y no
# admite la búsqueda por la dirección: se abre la página y se pega la nomenclatura.
BUSCADOR_SEACE3 = "https://prod2.seace.gob.pe/seacebus-uiwd-pub/buscadorPublico/buscadorPublico.xhtml"
VACIAS ={"de", "del", "la", "las", "el", "los", "y", "e", "o", "u", "para", "por", "en", "con", "a", "al", "un", "una"}


# ------------------------------------------------------------ palabras clave

def sin_tildes(texto):
    return "".join(ch for ch in unicodedata.normalize("NFD", texto) if unicodedata.category(ch) != "Mn")


COMILLAS = str.maketrans({c: '"' for c in "“”„‟«»″"})


def limpiar_frase(texto):
    """Una palabra clave tal como la escribió el usuario -> forma limpia ("" si no queda nada que buscar).
    Comillas tipográficas o sueltas, comillas vacías y espacios de más fuera; si toda la frase va entre
    comillas (y tiene más de una palabra) queda como frase exacta: 'ingeniero de sistemas ""' -> 'ingeniero de
    sistemas', '“sistema académico”' -> '"sistema académico"', '""' -> ''."""
    t = " ".join((texto or "").translate(COMILLAS).replace("''", '"').split())
    exacta = len(t) > 1 and t[0] == t[-1] == '"'
    t = " ".join(t.replace('"', " ").split())
    if not re.search(r"\w", t):
        return ""
    return f'"{t}"' if exacta and " " in t else t


def frases(lista):
    """Palabras clave limpias y sin repetidas: «académico» y «academico» (o en mayúsculas) son la misma."""
    vistas, salida = set(), []
    for f in map(limpiar_frase, lista):
        clave = sin_tildes(f.strip('"')).lower()
        if f and clave not in vistas:
            vistas.add(clave)
            salida.append(f)
    return salida


def limpio(texto):
    """Espacios dobles fuera y "¿" de vuelta a lo que era: SEACE guarda así las comillas y rayas
    tipográficas ("¿mejoramiento del estadio¿", "Cajabamba ¿ Huamachuco").
    ponytail: una pregunta real con "¿" saldría con comillas; en descripciones de compras no aparecen."""
    texto = " ".join((texto or "").split()).replace(" ¿ ", " – ")
    return texto.replace("¿", '"')


def raiz(palabra):
    """"académico" -> "académic", "sistemas" -> "sistem": así calza con académica, sistema..."""
    if len(palabra) >= 6:
        palabra = palabra[:-1] if palabra.endswith("s") else palabra
        palabra = palabra[:-1] if palabra[-1] in "aeoáéó" else palabra
    return palabra


def terminos(frase):
    return [raiz(p) for p in re.findall(r"\w+", frase.lower()) if p not in VACIAS]


def es_exacta(frase):
    return len(frase) > 1 and frase[0] == frase[-1] == '"'


def coincide(texto, frase):
    """True si el texto tiene todas las palabras de la frase (por raíz, sin tildes ni mayúsculas).
    Entre comillas, además tienen que ir juntas: dentro de una ventana de (palabras de la frase + 3).
    - sistema de seguridad ciudadana: "SISTEMA DE CÁMARAS ... SERVICIO DE SEGURIDAD CIUDADANA" sí;
    - "sistema académico": "SISTEMA DE GESTIÓN ACADÉMICA" sí, "sistema de aire ... servicios académicos" no.
    ponytail: prueba todas las combinaciones de posiciones; va sobrado para descripciones de ~100 palabras."""
    palabras = re.findall(r"\w+", sin_tildes(texto).lower())
    raices = [sin_tildes(r) for r in terminos(frase)]
    posiciones = [[i for i, p in enumerate(palabras) if p.startswith(r)] for r in raices]
    if not raices or not all(posiciones):
        return False
    if not es_exacta(frase):
        return True
    ventana = len(raices) + 3
    return any(max(combo) - min(combo) < ventana for combo in itertools.product(*posiciones))


def consulta(frase):
    """Qué se le pide a cada buscador: la raíz más larga de la frase (la más selectiva; si
    empatan, la última), con y sin tildes. "maíz" -> ["maíz", "maiz"]."""
    ts = terminos(frase)
    if not ts:
        return []
    mejor = max(reversed(ts), key=len)
    return list(dict.fromkeys([mejor, sin_tildes(mejor)]))


# ------------------------------------------------------------------- fuentes
# Todas devuelven el mismo formato de proceso:
# {id, fuente, tipo, titulo, entidad, codigo, url, cierre, abierta, inicio, convocatoria, monto}
# y, si aplica, "bases" (enlace al documento) y "pie_cierre" (qué es la fecha de cierre).

def _menores_vigentes(s, ahora, **filtros):
    """Contrataciones menores vigentes con la cotización abierta o por abrir, con los filtros del buscador
    (palabra_clave, codigo_departamento, codigo_provincia)."""
    salida, pagina = {}, 1
    while True:
        r = s.get(URL_MENORES, timeout=30, params={
            "anio": ahora.year, "lista_estado_contrato": 2,  # 2 = Vigente
            "page": pagina, "page_size": 100, "campo_orden": 1, "orden": 2, **filtros})
        r.raise_for_status()
        datos = r.json()
        for x in datos.get("data") or []:
            cierre = _fecha(x.get("fecFinCotizacion"), ahora.tzinfo)
            if not cierre or cierre < ahora:  # "Vigente" sigue así un tiempo después de cerrar la cotización
                continue
            inicio = _fecha(x.get("fecIniCotizacion"), ahora.tzinfo)
            salida[x["idContrato"]] = {
                "id": f"m-{x['idContrato']}", "fuente": "SEACE", "tipo": "Contratación menor",
                "titulo": limpio(x["desObjetoContrato"]), "entidad": limpio(x["nomEntidad"]),
                "codigo": x["desContratacion"], "url": FICHA_MENOR.format(x["idContrato"]),
                "cierre": cierre, "abierta": not inicio or inicio <= ahora, "inicio": inicio,
                "convocatoria": None, "monto": 0,
            }
        if pagina * 100 >= (datos.get("pageable") or {}).get("totalElements", 0):
            return list(salida.values())
        pagina += 1


def _una_vez(s, clave, descargar):
    """Lo que vale para todos los perfiles se descarga una sola vez por ejecución (o viene en la descarga
    compartida del recolector) y cada perfil recibe su copia: así marcar «nuevo» en uno no toca a otro."""
    compartido = getattr(s, "compartido", None)
    if compartido is None:
        return [dict(x) for x in descargar()]
    if clave not in compartido:
        compartido[clave] = descargar()
    return [dict(x) for x in compartido[clave]]


def todas_las_menores(s, ahora):
    """Todas las contrataciones menores vigentes del país (~2.400, 25 páginas): una descarga para todos."""
    return _una_vez(s, "menores_pais", lambda: _menores_vigentes(s, ahora))


def menores(s, frase, ahora):
    """Contrataciones menores vigentes que calzan con la frase y cuya cotización no ha cerrado."""
    return [x for x in todas_las_menores(s, ahora) if coincide(x["titulo"], frase)]


def _fecha(texto, zona):
    return datetime.strptime(texto, "%d/%m/%Y %H:%M:%S").replace(tzinfo=zona) if texto else None


def _monto(texto):
    try:
        return float(texto)
    except (TypeError, ValueError):
        return 0  # "---": valor referencial reservado


def procesos_oportunidades(filas, ahora):
    """Filas de Oportunidades de Negocio (una por ítem) -> un proceso por idProcedimiento, solo los
    que tienen el registro de participantes abierto o por abrir."""
    por_proceso = {}
    for fila in filas:
        por_proceso.setdefault(fila["idProcedimiento"], []).append(fila)
    salida = []
    for id_proceso, items in por_proceso.items():
        x = items[0]
        cierre = _fecha(x.get("fecFinParticipantes") or x.get("fechaFin"), ahora.tzinfo)
        if not cierre or cierre < ahora:
            continue
        inicio = _fecha(x.get("fecInicioParticipantes") or x.get("fechaInicio"), ahora.tzinfo)
        salida.append({
            "id": f"p-{id_proceso}", "fuente": "SEACE", "tipo": x.get("detTipoProceso") or "Procedimiento",
            "titulo": limpio(x.get("sintesisProceso") or x.get("detItem")), "entidad": limpio(x.get("detEntidad")),
            "codigo": x.get("nomenclatura") or "", "url": FICHA_PROCESO.format(id_proceso),
            "bases": URL_BASES.format(x["documentoBase"]) if x.get("documentoBase") else None,
            "cierre": cierre, "abierta": not inicio or inicio <= ahora, "inicio": inicio, "pie_cierre": "fin de registro",
            "convocatoria": _fecha(x.get("fechaConvocatoria"), ahora.tzinfo), "monto": _monto(x.get("valorReferencial")),
            # la búsqueda mira la descripción del proceso y la de todos sus ítems
            "texto": " ".join([x.get("sintesisProceso") or ""] + [i.get("detItem") or "" for i in items]),
        })
    return salida


def todos_los_procedimientos(s, ahora):
    """Todos los procedimientos de selección con registro abierto del país (~2.800 filas, una descarga)."""
    def descargar():
        r = s.get(URL_OPORTUNIDADES.format(dep="0", texto="0"), timeout=180)
        r.raise_for_status()
        return procesos_oportunidades(r.json() or [], ahora)
    return _una_vez(s, "procedimientos_pais", descargar)


def procedimientos(s, frase, ahora):
    """Procedimientos de selección con registro abierto que calzan con la frase."""
    return [x for x in todos_los_procedimientos(s, ahora) if coincide(x["texto"], frase)]


def normal(texto):
    return " ".join(sin_tildes(texto or "").upper().split())


def procedimientos_de_entidades(s, entidades, ahora):
    """{entidad: [procesos con registro abierto]} para las entidades que sigues (parte de su nombre,
    sin distinguir tildes ni mayúsculas). Descarga el listado completo una sola vez (~3.000 filas)."""
    procesos = todos_los_procedimientos(s, ahora)
    return {e: [x for x in procesos if normal(e) in normal(x["entidad"])] for e in entidades}


# --------------------------------------------------------------- ubicación
# Cada fuente guarda el lugar en otro sitio: las contrataciones menores en el detalle de sus ítems
# ("CUSCO/LA CONVENCION/SANTA ANA") y los procedimientos en la ficha del proceso, ítem por ítem. Se
# usa el lugar de entrega de los ítems (lo que importa para cotizar) y, si falta, el de la entidad.

URL_DETALLE_MENOR = "https://prod6.seace.gob.pe/v1/s8uit-services/buscadorpublico/contrataciones/listar-completo"
# El botón "Descargar requerimiento" de una contratación menor (TDR / especificaciones técnicas): se lista el
# archivo de la categoría 1 y se baja por su id. Es público y se puede enlazar directo.
URL_ARCHIVOS_MENOR = "https://prod6.seace.gob.pe/v1/s8uit-services/archivo/archivos-publico/listar-archivos-contrato/{}/1"
URL_REQUERIMIENTO = "https://prod6.seace.gob.pe/v1/s8uit-services/archivo/archivos-publico/descargar-archivo-contrato/{}"
DIAS_CACHE_LUGAR = 45  # un proceso sigue abierto 1 o 2 semanas; 45 días da margen de sobra

# prod6 (contrataciones menores) limita a quien le pide demasiado rápido: responde 403 {"message":"Forbidden"}
# y bloquea la IP unos 10 minutos. Medido el 21/10/2026 desde una IP de Perú: 2,5 consultas por segundo
# bloquean a las pocas decenas; 150 consultas a 1 por segundo pasaron sin problema. Los detalles (ubicación y
# requerimiento, uno por contratación) se piden a ese ritmo, con un tope por ejecución, y si llega un 403 se
# dejan de pedir hasta la próxima ejecución: lo que falte se completa mañana (queda guardado lo ya leído).
PAUSA_PROD6 = 1.0
MAX_CONSULTAS_PROD6 = 200   # por ejecución (unos 3 minutos y medio)
_ritmo = {"cerrojo": threading.Lock(), "ultimo": 0.0, "bloqueado": False, "restantes": MAX_CONSULTAS_PROD6}


def _pedir_prod6(s, url, **kwargs):
    if _ritmo["bloqueado"] or _ritmo["restantes"] <= 0:
        raise RuntimeError("tope de consultas al portal alcanzado (o el portal las limitó, HTTP 403); "
                           "se completa en la próxima ejecución")
    _ritmo["restantes"] -= 1
    with _ritmo["cerrojo"]:
        espera = _ritmo["ultimo"] + PAUSA_PROD6 - time.monotonic()
        if espera > 0:
            time.sleep(espera)
        _ritmo["ultimo"] = time.monotonic()
    r = s.get(url, timeout=60, **kwargs)
    if getattr(r, "status_code", 200) == 403:
        _ritmo["bloqueado"] = True
    r.raise_for_status()
    return r


def _lugar_de_menor(s, id_contrato):
    r = _pedir_prod6(s, URL_DETALLE_MENOR, params={"id_contrato": id_contrato})
    items = (r.json() or {}).get("uitContratoItemProjectionList") or []
    return " | ".join(dict.fromkeys(i["nomDistrito"].strip() for i in items if i.get("nomDistrito")))


def _requerimiento_de_menor(s, id_contrato):
    """Id del archivo del requerimiento ("" si la contratación no lo tiene)."""
    archivos = _pedir_prod6(s, URL_ARCHIVOS_MENOR.format(id_contrato)).json()
    return str(archivos[0]["idContratoArchivo"]) if isinstance(archivos, list) and archivos else ""


def _lugar_de_proceso(s, id_proceso):
    r = s.get(URL_FICHA_API.format(id_proceso), timeout=60)
    r.raise_for_status()
    ficha = r.json() or {}
    lugares = ["/".join(i[k].strip() for k in ("departamento", "provincia", "distrito"))
               for i in ficha.get("listaItems") or [] if i.get("departamento") and i.get("provincia") and i.get("distrito")]
    if not lugares:  # sin lugar en los ítems: el de la entidad que convoca
        c = (ficha.get("listaCronograma") or [{}])[0]
        if c.get("nombreDepartamento") and c.get("nombreProvincia") and c.get("nombreDistrito"):
            lugares = [f"{c['nombreDepartamento']}/{c['nombreProvincia']}/{c['nombreDistrito']}"]
    return " | ".join(dict.fromkeys(lugares))


def completar_lugares(s, procesos, cache, ahora, log=None):
    """Completa cada proceso de SEACE con su ubicación x["lugar"] ("CUSCO/LA CONVENCION/SANTA ANA", o varios
    separados por " | ") y, en las contrataciones menores, con el enlace directo a su requerimiento (x["bases"]).
    cache = {id: {"l": lugar, "r": id del archivo del requerimiento, "v": última vez visto}} se guarda en
    estado.json: cada día solo se consulta lo que no se había visto. Una consulta que falla deja ese dato
    vacío; no rompe el informe. Devuelve cuántas consultas no se pudieron hacer."""
    hoy = f"{ahora:%Y-%m-%d}"
    _ritmo["bloqueado"], _ritmo["restantes"] = False, MAX_CONSULTAS_PROD6
    pendientes, sin_leer = {}, 0
    for x in procesos:
        if x["fuente"] != "SEACE":
            continue
        guardado = cache.get(x["id"], {})
        if "l" in guardado and ("r" in guardado or not x["id"].startswith("m-")):
            guardado["v"] = hoy
        else:
            pendientes.setdefault(x["id"], []).append(x)

    def buscar(id_):
        numero, previo = id_.split("-", 1)[1], cache.get(id_, {})
        dato = {}
        try:
            dato["l"] = previo["l"] if "l" in previo else (_lugar_de_menor if id_.startswith("m-") else _lugar_de_proceso)(s, numero)
        except Exception as e:
            dato["fallo"] = dato.get("fallo", 0) + 1
            if log:
                log.warning("No se pudo leer la ubicación de %s: %s", id_, e)
        if id_.startswith("m-") and "r" not in previo:
            try:
                dato["r"] = _requerimiento_de_menor(s, numero)
            except Exception as e:
                dato["fallo"] = dato.get("fallo", 0) + 1
                if log:
                    log.warning("No se pudo leer el requerimiento de %s: %s", id_, e)
        return id_, dato

    with ThreadPoolExecutor(max_workers=4) as pool:  # pocas conexiones a la vez: son portales públicos
        for id_, dato in pool.map(buscar, pendientes):
            sin_leer += dato.pop("fallo", 0)
            if dato.get("l") or "r" in dato:
                cache.setdefault(id_, {}).update({k: v for k, v in dato.items() if k == "r" or v}, v=hoy)
    for x in procesos:
        guardado = cache.get(x["id"], {})
        if x["fuente"] == "SEACE":
            x["lugar"] = guardado.get("l", "")
            if x["id"].startswith("m-") and guardado.get("r"):
                x["bases"], x["bases_etiqueta"] = URL_REQUERIMIENTO.format(guardado["r"]), "Descargar requerimiento"
    limite = f"{ahora - timedelta(days=DIAS_CACHE_LUGAR):%Y-%m-%d}"
    for id_ in [k for k, v in cache.items() if v["v"] < limite]:
        del cache[id_]
    return sin_leer


# -------------------------------------------------------------- regiones

MAESTRAS_EMPAQUETADAS = Path(__file__).resolve().parent / "maestras.json"


def _empaquetada(clave):
    """Departamentos y provincias del SEACE tal como estaban en octubre de 2026 (maestras.json): casi no
    cambian, y es lo último que se usa cuando el portal rechaza la consulta y no hay respuesta guardada."""
    try:
        datos = json.loads(MAESTRAS_EMPAQUETADAS.read_text("utf-8"))
    except (OSError, ValueError):
        return None
    return datos["departamentos"] if clave == "dep" else datos["provincias"].get(clave[4:])


def maestra(s, url, guardadas, clave):
    """Lista de una maestra del SEACE (departamentos, provincias). El portal a veces responde un JSON de error
    ({"code": "403", ...}) en vez de la lista: se avisa con claridad y, si hay una respuesta buena de antes
    (guardadas = dict que se guarda en estado.json) o, si no, la copia que viene con el bot, se usa esa."""
    try:
        r = s.get(url, timeout=60)
        datos = r.json() if r.status_code == 200 else None
        if not isinstance(datos, list):
            raise RuntimeError(f"El portal respondió HTTP {r.status_code}: {r.text[:100]}")
        guardadas[clave] = datos
        return datos
    except Exception:
        if clave in guardadas:
            return guardadas[clave]
        if _empaquetada(clave):
            return _empaquetada(clave)
        raise


def resolver_zonas(s, textos, maestras=None):
    """["CUSCO", "APURIMAC/ABANCAY"] -> zonas con los códigos del SEACE. Una región sola trae todo el
    departamento (gobierno regional, provincias, distritos, redes de salud, UGEL...); REGION/PROVINCIA
    trae solo esa provincia. Falla con un mensaje claro si un nombre no existe."""
    maestras = {} if maestras is None else maestras
    departamentos = {normal(d["nom"]): d for d in maestra(s, f"{URL_MAESTRAS}/listar-departamento", maestras, "dep")}
    zonas = []
    for texto in textos:
        region, _, provincia = (p.strip() for p in texto.partition("/"))
        dep = departamentos.get(normal(region))
        if not dep:
            raise ValueError(f"REGIONES: no existe la región {region!r} (se escribe como en el SEACE, p. ej. MADRE DE DIOS)")
        zona = {"texto": texto, "region": dep["nom"], "dep_id": dep["id"], "dep_inei": dep["ubigeoInei"],
                "provincia": None, "prov_id": None}
        if provincia:
            provincias = {normal(p["nom"]): p for p in
                          maestra(s, f"{URL_MAESTRAS}/listar-provincia/{dep['id']}", maestras, f"prov{dep['id']}")}
            prov = provincias.get(normal(provincia))
            if not prov:
                raise ValueError(f"REGIONES: {dep['nom']} no tiene la provincia {provincia!r}")
            zona["provincia"], zona["prov_id"] = prov["nom"], prov["id"]
        zonas.append(zona)
    return zonas


def _provincia_de_ubigeo(s, ubigeo, id_proceso, cache):
    """Oportunidades de Negocio trae el distrito de la entidad como un número propio (no el del INEI):
    la provincia se lee de la ficha de un proceso de ese distrito y queda guardada en cache."""
    clave = str(ubigeo)
    if clave not in cache:
        ficha = s.get(URL_FICHA_API.format(id_proceso), timeout=60)
        ficha.raise_for_status()
        cronograma = (ficha.json() or {}).get("listaCronograma") or [{}]
        cache[clave] = normal(cronograma[0].get("nombreProvincia"))
    return cache[clave]


def procesos_de_zona(s, zona, ahora, cache_ubigeos):
    """Todo lo abierto en una región o provincia: procedimientos de selección y contrataciones menores."""
    r = s.get(URL_OPORTUNIDADES.format(dep=zona["dep_inei"], texto="0"), timeout=180)
    r.raise_for_status()
    filas = r.json() or []
    if zona["provincia"]:
        un_proceso = {}
        for f in filas:
            un_proceso.setdefault(f["ubigeo"], f["idProcedimiento"])
        adentro = {u for u, idp in un_proceso.items()
                   if _provincia_de_ubigeo(s, u, idp, cache_ubigeos) == normal(zona["provincia"])}
        filas = [f for f in filas if f["ubigeo"] in adentro]
    filtros = {"codigo_departamento": zona["dep_id"]}
    if zona["prov_id"]:
        filtros["codigo_provincia"] = zona["prov_id"]
    return procesos_oportunidades(filas, ahora) + _menores_vigentes(s, ahora, **filtros)
