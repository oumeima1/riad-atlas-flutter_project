import 'package:material_ui/material_ui.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';

import '../data/api_client.dart';
import '../main.dart' show authService, navy, reservationRepository;
import '../models/reservation.dart';

class MyReservationsScreen extends StatefulWidget {
  const MyReservationsScreen({super.key});
  @override
  State<MyReservationsScreen> createState() => _MyReservationsScreenState();
}

class _MyReservationsScreenState extends State<MyReservationsScreen> {
  late Future<void> load;
  @override
  void initState() {
    super.initState();
    load = authService.isSignedIn && !authService.isAdmin
        ? reservationRepository.refresh()
        : Future.value();
  }

  Future<void> refresh() {
    setState(() => load = reservationRepository.refresh());
    return load;
  }

  @override
  Widget build(BuildContext context) => Scaffold(
      appBar: AppBar(
          title: const Text('Mes séjours'),
          leading: IconButton(
              onPressed: () => context.go('/'),
              icon: const Icon(Icons.arrow_back))),
      body: !authService.isSignedIn
          ? _empty('Connectez-vous pour consulter vos demandes.',
              'Se connecter', () => context.go('/account'))
          : authService.isAdmin
              ? _empty(
                  'Les demandes clients ne sont pas disponibles depuis un compte administrateur.',
                  'Retour',
                  () => context.go('/'))
              : FutureBuilder<void>(
                  future: load,
                  builder: (context, snapshot) {
                    if (snapshot.connectionState == ConnectionState.waiting) {
                      return const Center(child: CircularProgressIndicator());
                    }
                    if (snapshot.hasError) {
                      return _empty(
                          snapshot.error is ApiException
                              ? (snapshot.error! as ApiException).message
                              : 'Impossible de charger vos demandes.',
                          'Réessayer',
                          refresh);
                    }
                    return AnimatedBuilder(
                        animation: reservationRepository,
                        builder: (context, _) {
                          final reservations =
                              reservationRepository.reservations;
                          if (reservations.isEmpty) {
                            return _empty(
                                'Vos demandes de séjour apparaîtront ici.',
                                'Découvrir les chambres',
                                () => context.go('/'));
                          }
                          return ListView(
                              padding: const EdgeInsets.all(18),
                              children: [
                                const Card(
                                    child: Padding(
                                        padding: EdgeInsets.all(14),
                                        child: Text(
                                            'Projet scolaire local · demandes fictives conservées dans la base locale · aucun séjour réel n’est réservé.',
                                            style: TextStyle(height: 1.4)))),
                                const SizedBox(height: 12),
                                for (final reservation in reservations)
                                  ReservationCard(reservation: reservation)
                              ]);
                        });
                  }));

  Widget _empty(String message, String action, VoidCallback callback) => Center(
      child: Padding(
          padding: const EdgeInsets.all(28),
          child: Column(mainAxisSize: MainAxisSize.min, children: [
            const Icon(Icons.event_available_outlined, size: 66, color: navy),
            const SizedBox(height: 16),
            const Text('Mes séjours',
                style: TextStyle(
                    fontSize: 21, fontWeight: FontWeight.bold, color: navy)),
            const SizedBox(height: 8),
            Text(message, textAlign: TextAlign.center),
            const SizedBox(height: 18),
            FilledButton(onPressed: callback, child: Text(action))
          ])));
}

class ReservationCard extends StatefulWidget {
  final Reservation reservation;
  const ReservationCard({super.key, required this.reservation});
  @override
  State<ReservationCard> createState() => _ReservationCardState();
}

class _ReservationCardState extends State<ReservationCard> {
  bool cancelling = false;
  @override
  Widget build(BuildContext context) {
    final reservation = widget.reservation;
    final format = DateFormat('dd MMM yyyy', 'fr_FR');
    final canCancel =
        reservation.status == 'En attente' || reservation.status == 'Confirmée';
    return Card(
        margin: const EdgeInsets.only(bottom: 14),
        child: Padding(
            padding: const EdgeInsets.all(18),
            child:
                Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Row(children: [
                Expanded(
                    child: Text(reservation.roomName,
                        style: const TextStyle(
                            fontSize: 19,
                            fontWeight: FontWeight.bold,
                            color: navy))),
                Chip(
                    label: Text(reservation.status),
                    backgroundColor: canCancel
                        ? const Color(0xFFE7F1E9)
                        : Colors.grey.shade200)
              ]),
              const SizedBox(height: 4),
              if (reservation.reference.isNotEmpty)
                Text('Référence ${reservation.reference}',
                    style:
                        const TextStyle(fontSize: 12, color: Colors.black54)),
              const SizedBox(height: 7),
              Text(
                  '${format.format(reservation.arrival)}  →  ${format.format(reservation.departure)}'),
              const SizedBox(height: 6),
              Text(
                  '${reservation.nights} nuit(s) · ${reservation.guests} voyageur(s)'),
              const SizedBox(height: 6),
              Text(
                  '${NumberFormat('#,##0.##', 'fr_FR').format(reservation.total)} ${reservation.currency}',
                  style: const TextStyle(fontWeight: FontWeight.w600)),
              if (canCancel)
                Align(
                    alignment: Alignment.centerRight,
                    child: TextButton.icon(
                        onPressed: cancelling
                            ? null
                            : () async {
                                final confirm = await showDialog<bool>(
                                    context: context,
                                    builder: (dialogContext) => AlertDialog(
                                            title: const Text(
                                                'Annuler ce séjour ?'),
                                            content: const Text(
                                                'Cette demande sera annulée auprès du serveur.'),
                                            actions: [
                                              TextButton(
                                                  onPressed: () =>
                                                      Navigator.pop(
                                                          dialogContext, false),
                                                  child: const Text('Garder')),
                                              FilledButton(
                                                  onPressed: () =>
                                                      Navigator.pop(
                                                          dialogContext, true),
                                                  child: const Text('Annuler'))
                                            ]));
                                if (confirm != true) return;
                                setState(() => cancelling = true);
                                try {
                                  await reservationRepository
                                      .cancel(reservation.id);
                                } on ApiException catch (e) {
                                  if (context.mounted) {
                                    ScaffoldMessenger.of(context).showSnackBar(
                                        SnackBar(content: Text(e.message)));
                                  }
                                } finally {
                                  if (mounted) {
                                    setState(() => cancelling = false);
                                  }
                                }
                              },
                        icon: const Icon(Icons.cancel_outlined),
                        label: Text(cancelling
                            ? 'Annulation…'
                            : 'Annuler la demande'))),
            ])));
  }
}
