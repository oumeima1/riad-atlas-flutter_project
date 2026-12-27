import '../models/hotel_room.dart';
import 'api_client.dart';

class RoomService {
  RoomService(this.api);
  final ApiClient api;
  Future<HotelRoom> get(String id) async {
    final response = await api.get('/api/rooms/$id');
    return HotelRoom.fromJson(response['data'] as Map<String, dynamic>);
  }

  Future<List<HotelRoom>> list(
      {String search = '',
      bool availableOnly = false,
      DateTime? arrival,
      DateTime? departure,
      int guests = 1}) async {
    final query = <String, String>{};
    if (arrival != null && departure != null) {
      query['check_in'] = formatDate(arrival);
      query['check_out'] = formatDate(departure);
      query['guests'] = '$guests';
    }
    final response =
        await api.get('/api/rooms', query: query.isEmpty ? null : query);
    final rooms = (response['data'] as List<dynamic>)
        .map((json) => HotelRoom.fromJson(json as Map<String, dynamic>))
        .where((room) => room.name.toLowerCase().contains(search.toLowerCase()))
        .toList();
    return rooms.where((room) => !availableOnly || room.isAvailable).toList();
  }

  Future<List<HotelRoom>> available(
      {required DateTime arrival,
      required DateTime departure,
      int guests = 1}) async {
    final response = await api.get('/api/rooms', query: {
      'check_in': formatDate(arrival),
      'check_out': formatDate(departure),
      'guests': '$guests'
    });
    return (response['data'] as List<dynamic>)
        .map((json) => HotelRoom.fromJson(json as Map<String, dynamic>))
        .where((room) => room.isAvailable)
        .toList();
  }

  static String formatDate(DateTime date) =>
      '${date.year.toString().padLeft(4, '0')}-${date.month.toString().padLeft(2, '0')}-${date.day.toString().padLeft(2, '0')}';
}
