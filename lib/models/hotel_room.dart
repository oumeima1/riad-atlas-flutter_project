class HotelRoom {
  final String id;
  final String name;
  final String type;
  final String description;
  final List<String> features;
  final int availableCount;
  final String imageUrl;
  final double pricePerNight;
  final int capacity;
  final String currency;
  final bool availabilityKnown;

  const HotelRoom({
    required this.id,
    required this.name,
    required this.type,
    required this.description,
    required this.features,
    required this.availableCount,
    required this.imageUrl,
    required this.pricePerNight,
    required this.capacity,
    this.currency = 'MAD',
    this.availabilityKnown = false,
  });

  bool get isAvailable => availabilityKnown && availableCount > 0;

  factory HotelRoom.fromJson(Map<String, dynamic> json) => HotelRoom(
        id: '${json['id']}',
        name: json['name'] as String,
        type: json['room_type'] as String,
        description: json['description'] as String,
        features:
            (json['amenities'] as List<dynamic>? ?? const []).cast<String>(),
        availableCount: int.tryParse(
                '${json['available_count'] ?? json['inventory'] ?? 0}') ??
            0,
        imageUrl: _firstRoomImage(json['images']),
        pricePerNight: double.tryParse('${json['price_per_night'] ?? 0}') ?? 0,
        capacity: int.tryParse('${json['capacity'] ?? 1}') ?? 1,
        currency: json['currency'] as String? ?? 'MAD',
        availabilityKnown: json.containsKey('available_count'),
      );
}

String _firstRoomImage(dynamic images) {
  if (images is List && images.isNotEmpty && images.first is Map) {
    return (images.first['image_url'] as String?) ?? '';
  }
  return '';
}
