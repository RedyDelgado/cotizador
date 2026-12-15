/// Valores que se fijan al compilar, por ejemplo:
///   flutter build apk --dart-define=API_URL=https://neoestado.example.com
///   --dart-define=GOOGLE_SERVER_CLIENT_ID=1234-abc.apps.googleusercontent.com
class Config {
  /// Dirección del panel de NEOESTADO (sin /api al final).
  static const apiUrl = String.fromEnvironment('API_URL', defaultValue: 'http://10.0.2.2:8000');

  /// ID de cliente OAuth «Aplicación web» de Google Cloud. Vacío: no se muestra el botón de Google.
  static const googleServerClientId = String.fromEnvironment('GOOGLE_SERVER_CLIENT_ID');

  /// Solo iOS: ID de cliente OAuth «iOS» de Google Cloud.
  static const googleIosClientId = String.fromEnvironment('GOOGLE_IOS_CLIENT_ID');

  static bool get googleEnabled => googleServerClientId.isNotEmpty;

  /// Contacto para renovar o suscribirse (WhatsApp, sin +). Vacío: no se muestra el botón.
  static const whatsapp = String.fromEnvironment('WHATSAPP');
}
