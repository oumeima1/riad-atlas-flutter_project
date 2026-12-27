import 'package:material_ui/material_ui.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/date_symbol_data_local.dart';

import 'data/api_client.dart';
import 'data/auth_service.dart';
import 'data/reservation_repository.dart';
import 'data/room_service.dart';
import 'screens/account_screen.dart';
import 'screens/my_reservations_screen.dart';
import 'screens/reservation_screen.dart';
import 'screens/rooms_screen.dart';

const navy = Color(0xFF172B3A);
const gold = Color(0xFFC6A56A);
late final ApiClient apiClient;
late final AuthService authService;
late final ReservationRepository reservationRepository;
late final RoomService roomService;

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await initializeDateFormatting('fr_FR');
  apiClient = ApiClient(
      baseUrl: const String.fromEnvironment('API_BASE_URL'),
      storage: const FlutterSecureStorage());
  authService = AuthService(apiClient);
  reservationRepository = ReservationRepository(apiClient);
  roomService = RoomService(apiClient);
  await authService.initialize();
  runApp(const RiadAtlasApp());
}

final appRouter = GoRouter(routes: [
  GoRoute(path: '/', builder: (_, __) => const RoomsScreen()),
  GoRoute(path: '/account', builder: (_, __) => const AccountScreen()),
  GoRoute(
      path: '/reservation/:roomId',
      builder: (_, state) =>
          ReservationScreen(roomId: state.pathParameters['roomId']!)),
  GoRoute(
      path: '/mes-reservations',
      builder: (_, __) => const MyReservationsScreen()),
]);

class RiadAtlasApp extends StatelessWidget {
  const RiadAtlasApp({super.key});
  @override
  Widget build(BuildContext context) => MaterialApp.router(
        title: 'Riad Atlas',
        debugShowCheckedModeBanner: false,
        routerConfig: appRouter,
        theme: ThemeData(
          useMaterial3: true,
          scaffoldBackgroundColor: const Color(0xFFFAF8F3),
          colorScheme: ColorScheme.fromSeed(
              seedColor: navy,
              primary: navy,
              secondary: gold,
              surface: Colors.white),
          appBarTheme: const AppBarTheme(
              backgroundColor: navy,
              foregroundColor: Colors.white,
              elevation: 0),
          inputDecorationTheme: InputDecorationTheme(
              border:
                  OutlineInputBorder(borderRadius: BorderRadius.circular(12))),
          filledButtonTheme: FilledButtonThemeData(
            style: FilledButton.styleFrom(
                backgroundColor: navy,
                foregroundColor: Colors.white,
                padding:
                    const EdgeInsets.symmetric(horizontal: 20, vertical: 15)),
          ),
        ),
      );
}
