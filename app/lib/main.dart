import 'package:intl/date_symbol_data_local.dart';
import 'package:material_ui/material_ui.dart';

import 'api.dart';
import 'background.dart';
import 'models.dart';
import 'screens/home_screen.dart';
import 'screens/login_screen.dart';
import 'theme.dart';


Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await initializeDateFormatting('es');
  runApp(const NeoestadoApp());
}

class NeoestadoApp extends StatelessWidget {
  const NeoestadoApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'NEOESTADO',
      debugShowCheckedModeBanner: false,
      theme: neoestadoTheme(),
      home: const Gate(),
    );
  }
}

/// Decide la primera pantalla: con sesión guardada va directo a los resultados.
class Gate extends StatefulWidget {
  const Gate({super.key});

  @override
  State<Gate> createState() => _GateState();
}

class _GateState extends State<Gate> {
  Account? _account;
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _start();
  }

  Future<void> _start() async {
    if (await Api.instance.token() != null) {
      try {
        _account = await Api.instance.me();
        await Notifier.enable();
      } on ApiException catch (e) {
        if (!e.unauthorized) _account = null;
      }
    }
    if (mounted) setState(() => _loading = false);
  }

  void _loggedIn(Account a) {
    setState(() => _account = a);
    Notifier.enable();
  }

  Future<void> _logout() async {
    await Notifier.disable();
    await Api.instance.logout();
    setState(() => _account = null);
  }

  @override
  Widget build(BuildContext context) {
    if (_loading) return const Scaffold(body: Center(child: CircularProgressIndicator()));
    final a = _account;
    if (a == null) return LoginScreen(onLoggedIn: _loggedIn);
    return HomeScreen(account: a, onLogout: _logout);
  }
}
