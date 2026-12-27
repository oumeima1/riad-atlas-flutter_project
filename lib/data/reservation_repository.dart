import 'package:flutter/foundation.dart';

import '../models/reservation.dart';
import 'api_client.dart';
import 'room_service.dart';

class ReservationRepository extends ChangeNotifier {
  ReservationRepository(this.api);
  final ApiClient api;
  List<Reservation> _reservations = [];
  List<Reservation> get reservations => List.unmodifiable(_reservations);

  Future<void> refresh() async {
    final result = await api.get('/api/reservations');
    _reservations = (result['data'] as List<dynamic>)
        .map((item) => Reservation.fromApi(item as Map<String, dynamic>))
        .toList();
    notifyListeners();
  }

  Future<Reservation> create(
      {required String roomId,
      required DateTime arrival,
      required DateTime departure,
      required int guests,
      required String guestName,
      required String guestEmail,
      required String guestPhone}) async {
    final result = await api.post('/api/reservations', {
      'room_id': int.parse(roomId),
      'check_in': RoomService.formatDate(arrival),
      'check_out': RoomService.formatDate(departure),
      'guests': guests,
      'guest_name': guestName,
      'guest_email': guestEmail,
      'guest_phone': guestPhone
    });
    final reservation =
        Reservation.fromApi(result['data'] as Map<String, dynamic>);
    _reservations = [reservation, ..._reservations];
    notifyListeners();
    return reservation;
  }

  Future<void> cancel(String id) async {
    await api.post('/api/reservations/$id/cancel');
    await refresh();
  }
}
