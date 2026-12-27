class Reservation {
  final String id;
  final String roomId;
  final String roomName;
  final DateTime arrival;
  final DateTime departure;
  final int guests;
  final double pricePerNight;
  final String status;
  final String reference;
  final String currency;

  const Reservation({
    required this.id,
    required this.roomId,
    required this.roomName,
    required this.arrival,
    required this.departure,
    required this.guests,
    required this.pricePerNight,
    this.status = 'En attente',
    this.reference = '',
    this.currency = 'MAD',
  });

  int get nights => departure.difference(arrival).inDays;
  double get total => nights * pricePerNight;

  factory Reservation.fromApi(Map<String, dynamic> json) => Reservation(
        id: '${json['id']}',
        roomId: '${json['room_id']}',
        roomName: json['room_name'] as String? ?? '',
        arrival: DateTime.parse(json['check_in'] as String),
        departure: DateTime.parse(json['check_out'] as String),
        guests: int.tryParse('${json['guests']}') ?? 1,
        pricePerNight: double.tryParse('${json['price_per_night']}') ?? 0,
        status: json['status'] as String? ?? 'En attente',
        reference: json['reference'] as String? ?? '',
        currency: json['currency'] as String? ?? 'MAD',
      );
}
