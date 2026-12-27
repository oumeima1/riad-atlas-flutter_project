class ReservationRules {
  static String? validate(
      {required DateTime? arrival,
      required DateTime? departure,
      required int guests,
      required int capacity}) {
    if (arrival == null || departure == null || !departure.isAfter(arrival)) {
      return 'Choisissez une arrivée et un départ valides.';
    }
    if (guests < 1 || guests > capacity) {
      return 'Le nombre de voyageurs dépasse la capacité de la chambre.';
    }
    return null;
  }
}
