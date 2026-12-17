import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'screens/login_screen.dart';
import 'screens/home_screen.dart';
import 'services/api.dart';

void main() {
  runApp(const SimApp());
}

class SimColors {
  static const green = Color(0xFF0E6B3E);
  static const greenDark = Color(0xFF0A5430);
  static const greenSoft = Color(0xFFE3F2E9);
  static const yellow = Color(0xFFF5B70A);
  static const orange = Color(0xFFE8813A);
  static const cream = Color(0xFFF5F3EA);
  static const brown = Color(0xFF6B4A2F);
}

class SimApp extends StatelessWidget {
  const SimApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'SIM Agricole CSAR',
      debugShowCheckedModeBanner: false,
      localizationsDelegates: const [
        GlobalMaterialLocalizations.delegate,
        GlobalWidgetsLocalizations.delegate,
        GlobalCupertinoLocalizations.delegate,
      ],
      supportedLocales: const [Locale('fr')],
      locale: const Locale('fr'),
      theme: ThemeData(
        useMaterial3: true,
        colorScheme: ColorScheme.fromSeed(
          seedColor: SimColors.green,
          primary: SimColors.green,
        ),
        scaffoldBackgroundColor: SimColors.cream,
        appBarTheme: const AppBarTheme(
          backgroundColor: SimColors.green,
          foregroundColor: Colors.white,
          centerTitle: true,
        ),
        inputDecorationTheme: InputDecorationTheme(
          filled: true,
          fillColor: Colors.white,
          border: OutlineInputBorder(
            borderRadius: BorderRadius.circular(12),
            borderSide: BorderSide(color: Colors.grey.shade300),
          ),
          enabledBorder: OutlineInputBorder(
            borderRadius: BorderRadius.circular(12),
            borderSide: BorderSide(color: Colors.grey.shade300),
          ),
        ),
      ),
      home: const AuthGate(),
    );
  }
}

class AuthGate extends StatefulWidget {
  const AuthGate({super.key});
  @override
  State<AuthGate> createState() => _AuthGateState();
}

class _AuthGateState extends State<AuthGate> {
  bool? loggedIn;

  @override
  void initState() {
    super.initState();
    Api.token.then((t) => setState(() => loggedIn = t != null));
  }

  @override
  Widget build(BuildContext context) {
    if (loggedIn == null) {
      return const Scaffold(body: Center(child: CircularProgressIndicator()));
    }
    return loggedIn! ? const HomeScreen() : const LoginScreen();
  }
}
