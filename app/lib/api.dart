import 'dart:convert';
import 'dart:io';

import 'package:flutter/services.dart' show rootBundle;
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:http/http.dart' as http;
import 'package:http/io_client.dart';

import 'config.dart';
import 'models.dart';

class ApiException implements Exception {
  final String message;
  final int status;
  final Map<String, dynamic> body;
  ApiException(this.message, this.status, [this.body = const {}]);

  /// El servicio no está vigente (o está en pausa).
  bool get notActive => status == 402;
  bool get unauthorized => status == 401;

  @override
  String toString() => message;
}

/// Habla con el panel de NEOESTADO (/api/app/...). Guarda el token en el almacén seguro del teléfono.
class Api {
  Api._();
  static final Api instance = Api._();

  static const _storage = FlutterSecureStorage();
  static const _tokenKey = 'neoestado_token';

  http.Client? _client;
  String? _token;

  /// Si el panel usa el certificado propio de Caddy (https://IP:8443), su CA raíz va en assets/ca.pem
  /// y solo se confía en ella además de las del sistema.
  Future<http.Client> _http() async {
    if (_client != null) return _client!;
    final context = SecurityContext(withTrustedRoots: true);
    try {
      final pem = await rootBundle.load('assets/ca.pem');
      if (pem.lengthInBytes > 64) context.setTrustedCertificatesBytes(pem.buffer.asUint8List());
    } catch (_) {
      // sin CA propia: solo las del sistema (un dominio con Let's Encrypt no necesita nada)
    }
    final io = HttpClient(context: context)..connectionTimeout = const Duration(seconds: 20);
    return _client = IOClient(io);
  }

  Future<String?> token() async => _token ??= await _storage.read(key: _tokenKey);

  Future<void> _saveToken(String token) async {
    _token = token;
    await _storage.write(key: _tokenKey, value: token);
  }

  Future<void> clearToken() async {
    _token = null;
    await _storage.delete(key: _tokenKey);
  }

  Future<Map<String, dynamic>> _send(String method, String path, {Map<String, dynamic>? body}) async {
    final client = await _http();
    final uri = Uri.parse('${Config.apiUrl.replaceAll(RegExp(r'/+$'), '')}/api/app/$path');
    final t = await token();
    final headers = {
      'Accept': 'application/json',
      'Content-Type': 'application/json',
      if (t != null) 'Authorization': 'Bearer $t',
    };
    http.Response r;
    try {
      final req = http.Request(method, uri)..headers.addAll(headers);
      if (body != null) req.body = jsonEncode(body);
      r = await http.Response.fromStream(await client.send(req).timeout(const Duration(seconds: 30)));
    } on HandshakeException {
      throw ApiException('No se pudo verificar el certificado del servidor.', 0);
    } catch (_) {
      throw ApiException('No hay conexión con NEOESTADO. Revisa tu internet e inténtalo de nuevo.', 0);
    }
    Map<String, dynamic> data = {};
    if (r.body.isNotEmpty) {
      try {
        final decoded = jsonDecode(utf8.decode(r.bodyBytes));
        if (decoded is Map<String, dynamic>) data = decoded;
      } catch (_) {}
    }
    if (r.statusCode >= 200 && r.statusCode < 300) return data;
    if (r.statusCode == 401) await clearToken();
    throw ApiException(_message(data, r.statusCode), r.statusCode, data);
  }

  String _message(Map<String, dynamic> data, int status) {
    final errors = data['errors'];
    if (errors is Map && errors.isNotEmpty) {
      final first = errors.values.first;
      if (first is List && first.isNotEmpty) return first.first.toString();
    }
    if (data['message'] is String && (data['message'] as String).isNotEmpty) return data['message'];
    if (status == 401) return 'Tu sesión terminó. Vuelve a entrar.';
    if (status == 429) return 'Demasiados intentos. Espera un minuto.';
    return 'Algo salió mal ($status). Inténtalo de nuevo.';
  }

  // ---------------------------------------------------------------- ingreso

  Future<String> requestCode(String email) async =>
      (await _send('POST', 'login/code', body: {'email': email}))['message'] ?? 'Te enviamos un código.';

  Future<Account> verifyCode(String email, String code) async {
    final data = await _send('POST', 'login/verify', body: {'email': email, 'code': code, 'device': _device()});
    await _saveToken(data['token']);
    return Account.fromJson(data['account']);
  }

  Future<Account> loginWithGoogle(String idToken) async {
    final data = await _send('POST', 'login/google', body: {'id_token': idToken, 'device': _device()});
    await _saveToken(data['token']);
    return Account.fromJson(data['account']);
  }

  Future<void> logout() async {
    try {
      await _send('POST', 'logout');
    } catch (_) {}
    await clearToken();
  }

  String _device() => 'app-${Platform.operatingSystem}';

  // ---------------------------------------------------------------- cuenta

  Future<Account> me() async => Account.fromJson((await _send('GET', 'me'))['data']);

  Future<Account> savePreferences(Preferences p) async =>
      Account.fromJson((await _send('PUT', 'preferences', body: p.toJson()))['data']);

  Future<Feed> feed() async => Feed.fromJson(await _send('GET', 'feed'));

  /// Este celular recibe avisos push (token de Firebase).
  Future<void> registerDevice(String token) async =>
      _send('POST', 'device', body: {'token': token, 'platform': Platform.isIOS ? 'ios' : 'android'});

  Future<void> forgetDevice(String token) async {
    try {
      await _send('DELETE', 'device', body: {'token': token});
    } catch (_) {}
  }

  List<Region>? _regions;
  Future<List<Region>> regions() async =>
      _regions ??= ((await _send('GET', 'regions'))['data'] as List).map((e) => Region.fromJson(e)).toList();
}
