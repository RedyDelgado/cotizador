"""Descarga compartida entre el recolector y el bot del VPS.

El SEACE y SERVIR bloquean las IP de fuera del Perú (desde el 12/12/2026 responden 403 al VPS de Francia).
Por eso las fuentes se descargan UNA vez desde una máquina en el Perú (`bot.py --recolectar`, en la PC del
administrador) y lo bajado se sube al panel. El bot del VPS lo carga en su sesión antes de armar los
informes: cada consulta que ya está en la descarga se responde desde ahí y solo lo que falte se pide en vivo.

Qué viaja (JSON comprimido con gzip):
- gets: las respuestas 200 de las consultas GET (url + parámetros -> contenido), las mismas que la sesión
  con caché de bot.py ya reutiliza entre perfiles;
- compartido: lo que cuesta varias llamadas y la sesión guarda ya procesado (SERVIR, MTPE, UNIQ, listados
  nacionales del SEACE);
- estado: las cachés de ubicación de procesos, ubigeos y maestras del recolector.
"""
import base64
import gzip
import hashlib
import json
import os
import socket
from datetime import datetime, timedelta

import requests
from requests.structures import CaseInsensitiveDict

VERSION = 1
CACHES_ESTADO = ("lugares", "ubigeos", "maestras")
MAX_EDAD = timedelta(hours=4)  # más vieja que esto no sirve para el informe de la mañana


def _a_json(v):
    if isinstance(v, datetime):
        return {"__dt__": v.isoformat()}
    if isinstance(v, dict):
        return {str(k): _a_json(x) for k, x in v.items()}
    if isinstance(v, (list, tuple, set)):
        return [_a_json(x) for x in v]
    return v


def _de_json(v):
    if isinstance(v, dict):
        if set(v) == {"__dt__"}:
            return datetime.fromisoformat(v["__dt__"])
        return {k: _de_json(x) for k, x in v.items()}
    if isinstance(v, list):
        return [_de_json(x) for x in v]
    return v


def huella(perfil):
    """Resume lo que busca un perfil: si cambia su configuración, la descarga ya no lo cubre."""
    claves = ("palabras", "entidades", "regiones", "uniq", "empleos", "empleo_palabras", "empleo_regiones", "empleo_sueldo")
    texto = json.dumps({k: perfil.get(k) for k in claves}, sort_keys=True, ensure_ascii=False, default=str)
    return hashlib.sha1(texto.encode("utf-8")).hexdigest()[:16]


def cubre(datos, perfil):
    return datos is not None and (datos.get("perfiles") or {}).get(perfil.get("clave") or perfil["nombre"]) == huella(perfil)


def exportar(s, estado, ahora, perfiles, previa=None):
    """Lo que la sesión `s` descargó (solo lo que salió bien), las cachés del estado y qué perfiles cubre (con la
    huella de su configuración). Con `previa` (una descarga que se completó), conserva su fecha y su cobertura."""
    gets = []
    for (url, params), r in s._cache.items():
        if isinstance(r, Exception) or r.status_code != 200:
            continue
        gets.append({"url": url, "params": [list(p) for p in params], "ct": r.headers.get("Content-Type", ""),
                     "enc": r.encoding, "body": base64.b64encode(r.content).decode("ascii")})
    compartido = [[list(k) if isinstance(k, tuple) else k, _a_json(v)]
                  for k, v in s.compartido.items() if not isinstance(v, Exception)]
    cubiertos = dict((previa or {}).get("perfiles") or {})
    cubiertos.update({p.get("clave") or p["nombre"]: huella(p) for p in perfiles})
    return {"version": VERSION, "generado": previa["generado"] if previa else ahora.isoformat(), "completado": ahora.isoformat(),
            "origen": socket.gethostname(), "perfiles": cubiertos, "gets": gets, "compartido": compartido, "estado": {k: estado.get(k, {}) for k in CACHES_ESTADO}}


def importar(s, datos, estado):
    """Carga la descarga en la sesión (sin pisar lo que la sesión ya tenga) y suma las cachés al estado.
    Devuelve cuántas consultas quedaron listas."""
    for g in datos.get("gets", []):
        clave = (g["url"], tuple(tuple(p) for p in g["params"]))
        if clave in s._cache:
            continue
        r = requests.Response()
        r.status_code, r.url, r.encoding = 200, g["url"], g.get("enc")
        r._content = base64.b64decode(g["body"])
        r.headers = CaseInsensitiveDict({"Content-Type": g.get("ct", "")})
        s._cache[clave] = r
    for k, v in datos.get("compartido", []):
        clave = tuple(k) if isinstance(k, list) else k
        s.compartido.setdefault(clave, _de_json(v))
    for nombre in CACHES_ESTADO:
        destino = estado.setdefault(nombre, {})
        for k, v in (datos.get("estado", {}).get(nombre) or {}).items():
            destino.setdefault(k, v)
    return len(datos.get("gets", []))


def generado(datos):
    return datetime.fromisoformat(datos["generado"])


def fresca(datos, ahora):
    return datos is not None and ahora - generado(datos) <= MAX_EDAD


# ----------------------------------------------------------------- panel

def _panel(ruta):
    return os.environ["PANEL_URL"].rstrip("/") + ruta


def _verificar():
    """El panel del VPS usa el certificado propio de Caddy: PANEL_CA apunta a su CA raíz."""
    return os.environ.get("PANEL_CA") or True


def _cabeceras():
    return {"Authorization": f"Bearer {os.environ['PANEL_TOKEN']}", "Accept": "application/json"}


def subir(datos):
    cuerpo = gzip.compress(json.dumps(datos, ensure_ascii=False).encode("utf-8"), compresslevel=6)
    r = requests.post(_panel("/api/bot/snapshot"), data=cuerpo, timeout=300, verify=_verificar(),
                      headers={**_cabeceras(), "Content-Type": "application/gzip"})
    r.raise_for_status()
    return len(cuerpo)


def bajar():
    """La última descarga subida al panel, o None si no hay."""
    r = requests.get(_panel("/api/bot/snapshot"), headers=_cabeceras(), timeout=120, verify=_verificar())
    if r.status_code == 404:
        return None
    r.raise_for_status()
    datos = json.loads(gzip.decompress(r.content))
    return datos if datos.get("version") == VERSION else None
