# NEOESTADO · App móvil (Flutter, Android e iOS)

El suscriptor entra con el **correo con el que está registrado en el panel** (le llega un código de 6 dígitos, o usa
«Continuar con Google»), elige qué quiere recibir (**cotizaciones y licitaciones**, **ofertas de empleo** o ambas)
y ve cada mañana lo que encontró el bot. Las **cotizaciones de la UNIQ no se muestran nunca** en la app.

- Solo entra quien está registrado. Si su pago no está vigente (o está en pausa) ve el aviso para renovar, no los resultados.
- Lo que cambia en la app se guarda en su ficha del panel: también cambia su correo y su Telegram.
- Android revisa cada ~2 horas en segundo plano y avisa con una notificación cuando hay novedades. iOS actualiza al abrir la app.

## Compilar (Windows)

Entorno ya instalado en `D:\dev` (Flutter, JDK 17, Android SDK):

```powershell
$env:JAVA_HOME = 'D:\dev\jdk17'; $env:Path = "D:\dev\flutter\bin;$env:JAVA_HOME\bin;$env:Path"
cd D:\Proyectos-GitHub\cotizador\app
flutter build apk --release --dart-define=API_URL=https://TU_DOMINIO_O_IP:8443 --dart-define=WHATSAPP=51999999999
```

El APK queda en `build\app\outputs\flutter-apk\app-release.apk`.

| Opción `--dart-define` | Para qué |
|---|---|
| `API_URL` | Dirección del panel (por defecto `http://10.0.2.2:8000`, el panel local visto desde el emulador) |
| `GOOGLE_SERVER_CLIENT_ID` | ID de cliente OAuth tipo **Aplicación web**. Sin él no aparece el botón de Google |
| `GOOGLE_IOS_CLIENT_ID` | ID de cliente OAuth tipo **iOS** (solo iPhone) |
| `WHATSAPP` | Número para el botón «Renovar por WhatsApp» (con 51, sin +) |

**Certificado del VPS:** el panel en `https://IP:8443` usa el certificado propio de Caddy. Copia su CA raíz a
`assets/ca.pem` antes de compilar:

```bash
docker exec neoestado-web cat /data/caddy/pki/authorities/local/root.crt
```

Con un dominio y certificado de Let's Encrypt no hace falta (deja `assets/ca.pem` vacío).

## Ingreso con Google (opcional)

1. En Google Cloud Console → *APIs y servicios → Credenciales* crea tres IDs de cliente OAuth:
   **Aplicación web**, **Android** (paquete `pe.neoestado.app` + huella SHA-1 de tu clave de firma) e **iOS**
   (bundle `pe.neoestado.neoestado`).
2. En el panel: `GOOGLE_CLIENT_IDS=<web>,<ios>` (el `aud` que firma Google es el ID web en Android y el de iOS en iPhone).
3. Compila con `--dart-define=GOOGLE_SERVER_CLIENT_ID=<web>` (y `GOOGLE_IOS_CLIENT_ID=<ios>`).
4. iOS: agrega en `ios/Runner/Info.plist` `GIDClientID` y el esquema de URL invertido del cliente iOS.

Huella SHA-1 de la clave de firma: `keytool -list -v -keystore TU_CLAVE.jks`.

## Firma para publicar

Crea `android/key.properties` (no se sube a git):

```
storePassword=...
keyPassword=...
keyAlias=neoestado
storeFile=D:/dev/neoestado-release.jks
```

Sin ese archivo el APK se firma con la clave de depuración (sirve para instalar y probar, no para Play Store).

## iOS (iPhone)

El proyecto ya está preparado: identificador `pe.neoestado.app` (el mismo de Android), avisos push
(`Runner.entitlements` y `UIBackgroundModes`), esquema de URL para «Continuar con Google» y `Podfile` con iOS 15.

**Sin Mac:** cada cambio en `app/` se compila en una Mac de GitHub (`.github/workflows/app-ios.yml`, pestaña
*Actions*). Así se sabe si algo se rompe en iPhone.

**Para publicarla falta (una sola vez):**
1. Cuenta de Apple Developer (USD 99 al año) y registrar el identificador `pe.neoestado.app` con *Push Notifications*.
2. Firebase → agregar app iOS `pe.neoestado.app` → descargar `GoogleService-Info.plist` a `ios/Runner/`.
3. Apple Developer → *Keys* → crear una clave APNs (.p8) y subirla en Firebase → *Cloud Messaging* → app iOS.
4. Google Cloud → crear el cliente OAuth tipo **iOS** (`pe.neoestado.app`); poner su ID invertido en
   `GOOGLE_REVERSED_CLIENT_ID` (`ios/Flutter/Debug.xcconfig` y `Release.xcconfig`), agregar su ID a `GOOGLE_CLIENT_IDS`
   del panel y compilar con `--dart-define=GOOGLE_IOS_CLIENT_ID=<id ios>`.
5. Compilar y subir a TestFlight: en una Mac (`flutter build ipa ...`) o con un servicio en la nube (Codemagic).

## Panel (backend)

La app usa `/api/app/*` del panel (`panel/routes/api.php`): `login/code`, `login/verify`, `login/google`, `me`,
`preferences`, `feed`, `regions`, `logout`. El bot publica lo encontrado con `POST /api/bot/feed`.
El panel necesita correo SMTP (`MAIL_*`, lo pide `deploy/vps/preparar.sh`) para enviar los códigos.

## Publicar el APK para los suscriptores

El panel sirve la app en `https://neoestado.com/app` y, en cuanto el APK está subido, cada informe por correo
trae el botón «Descargar la app NEOESTADO (Android)».

```bash
flutter build apk --release --dart-define=API_URL=https://neoestado.com --dart-define=GOOGLE_SERVER_CLIENT_ID=<ID web de Google>
scp build/app/outputs/flutter-apk/app-release.apk root@VPS:/root/NEOESTADO.apk
# en el VPS:
docker cp /root/NEOESTADO.apk neoestado-panel:/data/NEOESTADO.apk
```

Firma: `android/key.properties` y `android/neoestado-release.jks` (no van a git). **Guarda una copia**:
sin esa clave los celulares no aceptan actualizaciones encima de la app instalada.
