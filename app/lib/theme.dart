import 'package:material_ui/material_ui.dart';

/// Paleta de la marca NEOESTADO: la misma del informe por correo (informe.py) y del panel (Tailwind violet + slate).
class Marca {
  static const v50 = Color(0xFFF5F3FF);
  static const v100 = Color(0xFFEDE9FE);
  static const v200 = Color(0xFFDDD6FE);
  static const v500 = Color(0xFF8B5CF6);
  static const v600 = Color(0xFF7C3AED);
  static const v700 = Color(0xFF6D28D9); // botones e iconos
  static const v800 = Color(0xFF5B21B6); // enlaces y etiquetas (el morado del logo)
  static const v950 = Color(0xFF2E1065); // títulos

  static const texto = Color(0xFF111827);
  static const cuerpo = Color(0xFF374151);
  static const suave = Color(0xFF6B7280);
  static const linea = Color(0xFFE5E7EB);
  static const borde = Color(0xFFCBD5E1); // slate-300
  static const fondo = Color(0xFFF1F5F9); // slate-100, fondo del panel

  static const rojo = Color(0xFFB91C1C);
  static const rojoTinta = Color(0xFFFEF2F2);
  static const rojoBorde = Color(0xFFFECACA);
  static const ambar = Color(0xFFB45309);
}

ThemeData neoestadoTheme() {
  final scheme = const ColorScheme.light(
    primary: Marca.v700,
    onPrimary: Colors.white,
    primaryContainer: Marca.v100,
    onPrimaryContainer: Marca.v950,
    secondary: Marca.v800,
    onSecondary: Colors.white,
    secondaryContainer: Marca.v50,
    onSecondaryContainer: Marca.v800,
    tertiary: Marca.v600,
    surface: Colors.white,
    onSurface: Marca.texto,
    onSurfaceVariant: Marca.suave,
    surfaceContainerLowest: Colors.white,
    surfaceContainerLow: Colors.white,
    surfaceContainer: Marca.v50,
    surfaceContainerHigh: Marca.v50,
    surfaceContainerHighest: Marca.v100,
    outline: Marca.borde,
    outlineVariant: Marca.linea,
    error: Marca.rojo,
    onError: Colors.white,
  );
  final redondeo = BorderRadius.circular(12);
  return ThemeData(
    useMaterial3: true,
    colorScheme: scheme,
    scaffoldBackgroundColor: Marca.fondo,
    appBarTheme: const AppBarTheme(
      backgroundColor: Colors.white,
      foregroundColor: Marca.v950,
      surfaceTintColor: Colors.transparent,
      elevation: 0,
      scrolledUnderElevation: 0.5,
      shape: Border(bottom: BorderSide(color: Marca.linea)),
      titleTextStyle: TextStyle(color: Marca.v950, fontSize: 18, fontWeight: FontWeight.w600),
    ),
    tabBarTheme: const TabBarThemeData(
      labelColor: Marca.v800,
      unselectedLabelColor: Marca.suave,
      indicatorColor: Marca.v700,
      dividerColor: Marca.linea,
    ),
    cardTheme: CardThemeData(
      color: Colors.white,
      surfaceTintColor: Colors.transparent,
      elevation: 0,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16), side: const BorderSide(color: Marca.linea)),
    ),
    filledButtonTheme: FilledButtonThemeData(
      style: FilledButton.styleFrom(
        backgroundColor: Marca.v700,
        foregroundColor: Colors.white,
        shape: RoundedRectangleBorder(borderRadius: redondeo),
        textStyle: const TextStyle(fontWeight: FontWeight.w600, fontSize: 15),
      ),
    ),
    outlinedButtonTheme: OutlinedButtonThemeData(
      style: OutlinedButton.styleFrom(
        foregroundColor: Marca.cuerpo,
        side: const BorderSide(color: Marca.borde),
        shape: RoundedRectangleBorder(borderRadius: redondeo),
      ),
    ),
    textButtonTheme: TextButtonThemeData(style: TextButton.styleFrom(foregroundColor: Marca.v800)),
    inputDecorationTheme: InputDecorationTheme(
      filled: true,
      fillColor: Colors.white,
      border: OutlineInputBorder(borderRadius: redondeo, borderSide: const BorderSide(color: Marca.borde)),
      enabledBorder: OutlineInputBorder(borderRadius: redondeo, borderSide: const BorderSide(color: Marca.borde)),
      focusedBorder: OutlineInputBorder(borderRadius: redondeo, borderSide: const BorderSide(color: Marca.v600, width: 2)),
    ),
    chipTheme: ChipThemeData(
      backgroundColor: Marca.v50,
      selectedColor: Marca.v100,
      side: const BorderSide(color: Marca.v200),
      labelStyle: const TextStyle(color: Marca.v800, fontWeight: FontWeight.w500),
      deleteIconColor: Marca.v800,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
    ),
    switchTheme: SwitchThemeData(
      trackColor: WidgetStateProperty.resolveWith((s) => s.contains(WidgetState.selected) ? Marca.v700 : null),
    ),
    progressIndicatorTheme: const ProgressIndicatorThemeData(color: Marca.v700),
    snackBarTheme: const SnackBarThemeData(backgroundColor: Marca.v950, behavior: SnackBarBehavior.floating),
    dividerTheme: const DividerThemeData(color: Marca.linea),
  );
}
