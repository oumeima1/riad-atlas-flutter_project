import 'package:material_ui/material_ui.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';
import 'package:table_calendar/table_calendar.dart';

import '../data/api_client.dart';
import '../main.dart'
    show authService, gold, navy, reservationRepository, roomService;
import '../models/hotel_room.dart';
import '../models/reservation_rules.dart';

class ReservationScreen extends StatefulWidget {
  final String roomId;
  const ReservationScreen({super.key, required this.roomId});
  @override
  State<ReservationScreen> createState() => _ReservationScreenState();
}

class _ReservationScreenState extends State<ReservationScreen> {
  late Future<HotelRoom> roomFuture;
  DateTime focused = DateTime.now();
  DateTime? arrival;
  DateTime? departure;
  int guests = 1;
  bool saving = false;
  String? error;
  final phone = TextEditingController();
  int get nights => arrival == null || departure == null
      ? 0
      : departure!.difference(arrival!).inDays;
  @override
  void initState() {
    super.initState();
    roomFuture = roomService.get(widget.roomId);
    phone.text = authService.profile?['phone'] as String? ?? '';
  }

  @override
  void dispose() {
    phone.dispose();
    super.dispose();
  }

  Future<void> submit(HotelRoom room) async {
    if (!authService.isSignedIn || authService.isAdmin) {
      context.push('/account');
      return;
    }
    final validation = ReservationRules.validate(
        arrival: arrival,
        departure: departure,
        guests: guests,
        capacity: room.capacity);
    if (validation != null) {
      setState(() => error = validation);
      return;
    }
    if (phone.text.trim().length < 7) {
      setState(() => error = 'Saisissez un numéro de téléphone valide.');
      return;
    }
    setState(() {
      saving = true;
      error = null;
    });
    try {
      final created = await reservationRepository.create(
          roomId: room.id,
          arrival: arrival!,
          departure: departure!,
          guests: guests,
          guestName: authService.profile?['name'] as String? ?? '',
          guestEmail: authService.profile?['email'] as String? ?? '',
          guestPhone: phone.text.trim());
      if (!mounted) return;
      await showDialog<void>(
          context: context,
          builder: (dialogContext) => AlertDialog(
                  title: const Text('Demande de démonstration enregistrée'),
                  content: Text(
                      'Projet scolaire local — aucune réservation réelle.\nRéférence ${created.reference}\nStatut : ${created.status}\nTotal calculé par le serveur : ${NumberFormat('#,##0.##', 'fr_FR').format(created.total)} ${created.currency}'),
                  actions: [
                    FilledButton(
                        onPressed: () => Navigator.pop(dialogContext),
                        child: const Text('Voir mes séjours'))
                  ]));
      if (mounted) context.go('/mes-reservations');
    } on ApiException catch (e) {
      if (mounted) setState(() => error = e.message);
    } finally {
      if (mounted) setState(() => saving = false);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
      appBar: AppBar(
          title: const Text('Votre séjour'),
          leading: IconButton(
              onPressed: () => context.pop(),
              icon: const Icon(Icons.arrow_back))),
      body: FutureBuilder<HotelRoom>(
          future: roomFuture,
          builder: (context, snapshot) {
            if (snapshot.connectionState == ConnectionState.waiting) {
              return const Center(child: CircularProgressIndicator());
            }
            if (snapshot.hasError || !snapshot.hasData) {
              return Center(
                  child: Padding(
                      padding: const EdgeInsets.all(24),
                      child: Column(mainAxisSize: MainAxisSize.min, children: [
                        Text(snapshot.error is ApiException
                            ? (snapshot.error! as ApiException).message
                            : 'Chambre introuvable.'),
                        const SizedBox(height: 12),
                        OutlinedButton(
                            onPressed: () => context.pop(),
                            child: const Text('Retour aux chambres'))
                      ])));
            }
            final room = snapshot.data!;
            final dateFormat = DateFormat('dd/MM/yyyy', 'fr_FR');
            final width = MediaQuery.sizeOf(context).width;
            return Center(
                child: ConstrainedBox(
                    constraints: const BoxConstraints(maxWidth: 900),
                    child:
                        ListView(padding: const EdgeInsets.all(20), children: [
                      Text(room.name,
                          style: const TextStyle(
                              fontSize: 27,
                              fontWeight: FontWeight.bold,
                              color: navy)),
                      const SizedBox(height: 5),
                      Text(room.description),
                      const SizedBox(height: 16),
                      if (width > 720)
                        Row(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Expanded(child: _calendar()),
                              const SizedBox(width: 18),
                              Expanded(child: _summary(room, dateFormat))
                            ])
                      else ...[
                        _calendar(),
                        const SizedBox(height: 16),
                        _summary(room, dateFormat)
                      ],
                      const SizedBox(height: 14),
                      TextFormField(
                          controller: phone,
                          keyboardType: TextInputType.phone,
                          decoration: const InputDecoration(
                              labelText: 'Téléphone du voyageur',
                              prefixIcon: Icon(Icons.phone))),
                      if (error != null)
                        Padding(
                            padding: const EdgeInsets.only(top: 12),
                            child: Text(error!,
                                style: TextStyle(
                                    color:
                                        Theme.of(context).colorScheme.error))),
                      const SizedBox(height: 15),
                      SizedBox(
                          height: 52,
                          child: FilledButton(
                              onPressed: saving ? null : () => submit(room),
                              child: Text(saving
                                  ? 'Envoi au serveur…'
                                  : authService.isSignedIn
                                      ? 'Envoyer la demande'
                                      : 'Connexion requise'))),
                    ])));
          }));

  Widget _calendar() => Card(
      child: Padding(
          padding: const EdgeInsets.all(10),
          child: TableCalendar<void>(
              firstDay: DateTime.now(),
              lastDay: DateTime.now().add(const Duration(days: 730)),
              focusedDay: focused,
              rangeStartDay: arrival,
              rangeEndDay: departure,
              rangeSelectionMode: RangeSelectionMode.toggledOn,
              locale: 'fr_FR',
              availableCalendarFormats: const {CalendarFormat.month: 'Mois'},
              headerStyle: const HeaderStyle(
                  formatButtonVisible: false, titleCentered: true),
              calendarStyle: CalendarStyle(
                  todayDecoration: BoxDecoration(
                      color: navy.withValues(alpha: .22),
                      shape: BoxShape.circle),
                  rangeStartDecoration:
                      const BoxDecoration(color: navy, shape: BoxShape.circle),
                  rangeEndDecoration:
                      const BoxDecoration(color: navy, shape: BoxShape.circle),
                  rangeHighlightColor: const Color(0xFFEDE2CB),
                  withinRangeTextStyle: const TextStyle(color: navy)),
              onPageChanged: (day) => focused = day,
              onRangeSelected: (start, end, day) => setState(() {
                    focused = day;
                    arrival = start;
                    departure = end;
                    error = null;
                  }))));

  Widget _summary(HotelRoom room, DateFormat format) => Card(
      child: Padding(
          padding: const EdgeInsets.all(18),
          child:
              Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            const Text('Récapitulatif',
                style: TextStyle(
                    fontSize: 19, fontWeight: FontWeight.bold, color: navy)),
            const SizedBox(height: 14),
            Text(
                'Arrivée   ${arrival == null ? 'À choisir' : format.format(arrival!)}'),
            const SizedBox(height: 8),
            Text(
                'Départ   ${departure == null ? 'À choisir' : format.format(departure!)}'),
            const SizedBox(height: 8),
            Text(
                '$nights nuit(s) · ${NumberFormat('#,##0.##', 'fr_FR').format(room.pricePerNight)} ${room.currency} / nuit'),
            const SizedBox(height: 14),
            DropdownButtonFormField<int>(
                initialValue: guests,
                decoration: const InputDecoration(labelText: 'Voyageurs'),
                items: List.generate(
                    room.capacity,
                    (index) => DropdownMenuItem(
                        value: index + 1,
                        child: Text('${index + 1} voyageur(s)'))),
                onChanged: (value) => setState(() => guests = value ?? 1)),
            const SizedBox(height: 16),
            Row(children: [
              const Expanded(
                  child: Text('Estimation',
                      style: TextStyle(fontWeight: FontWeight.w600))),
              Text(
                  '${NumberFormat('#,##0.##', 'fr_FR').format(nights * room.pricePerNight)} ${room.currency}',
                  style: const TextStyle(
                      color: navy, fontWeight: FontWeight.bold, fontSize: 17))
            ]),
            const SizedBox(height: 5),
            const Text('Le montant final est calculé par le serveur.',
                style: TextStyle(fontSize: 12, color: Colors.black54)),
            const SizedBox(height: 10),
            const Row(children: [
              Icon(Icons.lock_outline, size: 15, color: gold),
              SizedBox(width: 5),
              Expanded(
                  child: Text(
                      'La disponibilité est revérifiée au moment de l’envoi.',
                      style: TextStyle(fontSize: 12)))
            ]),
          ])));
}
