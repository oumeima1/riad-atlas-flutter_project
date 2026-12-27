import 'package:flutter_test/flutter_test.dart';
import 'package:riad_atlas_flutter/models/reservation_rules.dart';

void main() {
  final arrival = DateTime(2035, 5, 10);
  test('accepts an ordered date range within room capacity', () {
    expect(
        ReservationRules.validate(
            arrival: arrival,
            departure: DateTime(2035, 5, 12),
            guests: 2,
            capacity: 2),
        isNull);
  });
  test('rejects missing, same-day, and reversed dates', () {
    expect(
        ReservationRules.validate(
            arrival: null,
            departure: DateTime(2035, 5, 12),
            guests: 1,
            capacity: 2),
        isNotNull);
    expect(
        ReservationRules.validate(
            arrival: arrival, departure: arrival, guests: 1, capacity: 2),
        isNotNull);
    expect(
        ReservationRules.validate(
            arrival: DateTime(2035, 5, 12),
            departure: arrival,
            guests: 1,
            capacity: 2),
        isNotNull);
  });
  test('rejects guest count beyond capacity', () {
    expect(
        ReservationRules.validate(
            arrival: arrival,
            departure: DateTime(2035, 5, 12),
            guests: 3,
            capacity: 2),
        isNotNull);
  });
}
