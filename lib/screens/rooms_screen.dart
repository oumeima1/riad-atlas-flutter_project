import 'package:material_ui/material_ui.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';

import '../data/api_client.dart';
import '../main.dart' show authService, gold, navy, roomService;
import '../models/hotel_room.dart';

class RoomsScreen extends StatefulWidget {
  const RoomsScreen({super.key});
  @override
  State<RoomsScreen> createState() => _RoomsScreenState();
}

class _RoomsScreenState extends State<RoomsScreen> {
  String query = '';
  bool availableOnly = false;
  DateTimeRange? dates;
  int guests = 1;
  @override
  Widget build(BuildContext context) {
    final wide = MediaQuery.sizeOf(context).width > 760;
    return Scaffold(
        appBar: AppBar(
            title: const Text('RIAD ATLAS',
                style:
                    TextStyle(letterSpacing: 2, fontWeight: FontWeight.w700)),
            actions: [
              TextButton.icon(
                  onPressed: () => context.go('/mes-reservations'),
                  icon: const Icon(Icons.luggage_outlined, color: Colors.white),
                  label: const Text('Mes séjours',
                      style: TextStyle(color: Colors.white))),
              AnimatedBuilder(
                  animation: authService,
                  builder: (context, _) => TextButton.icon(
                      onPressed: () => context.go('/account'),
                      icon: Icon(
                          authService.isSignedIn
                              ? Icons.account_circle_outlined
                              : Icons.login,
                          color: Colors.white),
                      label: Text(
                          authService.isSignedIn ? 'Mon compte' : 'Connexion',
                          style: const TextStyle(color: Colors.white)))),
              const SizedBox(width: 12),
            ]),
        body: CustomScrollView(slivers: [
          SliverToBoxAdapter(child: _Hero(wide: wide)),
          SliverToBoxAdapter(
              child: Center(
                  child: ConstrainedBox(
                      constraints: const BoxConstraints(maxWidth: 1120),
                      child: Padding(
                          padding: const EdgeInsets.fromLTRB(20, 30, 20, 14),
                          child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                const Text('L’art de séjourner',
                                    style: TextStyle(
                                        fontSize: 27,
                                        fontWeight: FontWeight.w700,
                                        color: navy)),
                                const SizedBox(height: 5),
                                const Text(
                                    'Des chambres pensées comme un havre de paix au cœur du Maroc.'),
                                const SizedBox(height: 18),
                                Wrap(
                                    spacing: 12,
                                    runSpacing: 10,
                                    crossAxisAlignment:
                                        WrapCrossAlignment.center,
                                    children: [
                                      SizedBox(
                                          width: wide ? 320 : 290,
                                          child: TextField(
                                              onChanged: (value) =>
                                                  setState(() => query = value),
                                              decoration: const InputDecoration(
                                                  prefixIcon:
                                                      Icon(Icons.search),
                                                  hintText:
                                                      'Rechercher une chambre',
                                                  filled: true))),
                                      OutlinedButton.icon(
                                          onPressed: () async {
                                            final now = DateTime.now();
                                            final picked =
                                                await showDateRangePicker(
                                                    context: context,
                                                    firstDate:
                                                        DateTime(now.year,
                                                            now.month, now.day),
                                                    lastDate: now.add(
                                                        const Duration(
                                                            days: 730)),
                                                    initialDateRange: dates,
                                                    helpText:
                                                        'Dates du séjour');
                                            if (picked != null) {
                                              setState(() {
                                                dates = picked;
                                                availableOnly = true;
                                              });
                                            }
                                          },
                                          icon:
                                              const Icon(Icons.calendar_month),
                                          label: Text(dates == null
                                              ? 'Dates'
                                              : '${DateFormat('dd/MM').format(dates!.start)} – ${DateFormat('dd/MM').format(dates!.end)}')),
                                      DropdownButton<int>(
                                          value: guests,
                                          items: List.generate(
                                              6,
                                              (i) => DropdownMenuItem(
                                                  value: i + 1,
                                                  child:
                                                      Text('${i + 1} pers.'))),
                                          onChanged: (value) => setState(
                                              () => guests = value ?? 1)),
                                      if (dates != null)
                                        FilterChip(
                                            label: const Text('Disponibles'),
                                            selected: availableOnly,
                                            onSelected: (value) => setState(
                                                () => availableOnly = value)),
                                      if (dates != null)
                                        TextButton(
                                            onPressed: () => setState(() {
                                                  dates = null;
                                                  availableOnly = false;
                                                }),
                                            child: const Text('Effacer'))
                                    ]),
                              ]))))),
          SliverToBoxAdapter(
              child: FutureBuilder<List<HotelRoom>>(
                  future: roomService.list(
                      search: query,
                      availableOnly: availableOnly,
                      arrival: dates?.start,
                      departure: dates?.end,
                      guests: guests),
                  builder: (context, snapshot) {
                    if (snapshot.connectionState == ConnectionState.waiting) {
                      return const Padding(
                          padding: EdgeInsets.all(40),
                          child: Center(child: CircularProgressIndicator()));
                    }
                    if (snapshot.hasError) {
                      return Center(
                          child: Padding(
                              padding: const EdgeInsets.all(34),
                              child: Column(children: [
                                const Icon(Icons.cloud_off_outlined,
                                    size: 45, color: navy),
                                const SizedBox(height: 10),
                                Text(snapshot.error is ApiException
                                    ? (snapshot.error! as ApiException).message
                                    : 'Impossible de charger les chambres.'),
                                const SizedBox(height: 12),
                                OutlinedButton.icon(
                                    onPressed: () => setState(() {}),
                                    icon: const Icon(Icons.refresh),
                                    label: const Text('Réessayer'))
                              ])));
                    }
                    final rooms = snapshot.data ?? [];
                    if (rooms.isEmpty) {
                      return const Padding(
                          padding: EdgeInsets.all(36),
                          child: Center(
                              child: Text(
                                  'Aucune chambre disponible pour le moment.')));
                    }
                    return Padding(
                        padding: const EdgeInsets.fromLTRB(20, 6, 20, 30),
                        child: Center(
                            child: ConstrainedBox(
                                constraints:
                                    const BoxConstraints(maxWidth: 1120),
                                child: LayoutBuilder(builder: (context, box) {
                                  final count = box.maxWidth > 850
                                      ? 3
                                      : (box.maxWidth > 560 ? 2 : 1);
                                  return Wrap(
                                      spacing: 18,
                                      runSpacing: 18,
                                      children: [
                                        for (final room in rooms)
                                          SizedBox(
                                              width: (box.maxWidth -
                                                      ((count - 1) * 18)) /
                                                  count,
                                              child: RoomCard(room: room))
                                      ]);
                                }))));
                  })),
          const SliverToBoxAdapter(child: _Footer()),
        ]));
  }
}

class _Hero extends StatelessWidget {
  final bool wide;
  const _Hero({required this.wide});
  @override
  Widget build(BuildContext context) => SizedBox(
      height: wide ? 350 : 300,
      child: Stack(fit: StackFit.expand, children: [
        Image.network(
            'https://images.unsplash.com/photo-1510798831971-661eb04b3739?w=1800&q=90',
            fit: BoxFit.cover,
            errorBuilder: (_, __, ___) => Container(color: navy)),
        Container(
            decoration: const BoxDecoration(
                gradient: LinearGradient(
                    begin: Alignment.centerLeft,
                    end: Alignment.centerRight,
                    colors: [
              Color(0xE6172B3A),
              Color(0x66172B3A),
              Colors.transparent
            ]))),
        Center(
            child: ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 1120),
                child: Padding(
                    padding: const EdgeInsets.all(24),
                    child: Align(
                        alignment: Alignment.centerLeft,
                        child: ConstrainedBox(
                            constraints: const BoxConstraints(maxWidth: 540),
                            child: Column(
                                mainAxisAlignment: MainAxisAlignment.center,
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  const Text('IFRANE · MAROC',
                                      style: TextStyle(
                                          color: gold,
                                          letterSpacing: 3,
                                          fontWeight: FontWeight.bold)),
                                  const SizedBox(height: 12),
                                  Text('Votre parenthèse\nà l’Atlas',
                                      style: TextStyle(
                                          color: Colors.white,
                                          fontSize: wide ? 44 : 36,
                                          height: 1.08,
                                          fontWeight: FontWeight.w700)),
                                  const SizedBox(height: 12),
                                  const Text(
                                      'L’hospitalité marocaine, le calme des montagnes et le charme d’une maison singulière.',
                                      style: TextStyle(
                                          color: Colors.white, height: 1.45))
                                ])))))),
      ]));
}

class RoomCard extends StatelessWidget {
  final HotelRoom room;
  const RoomCard({super.key, required this.room});
  @override
  Widget build(BuildContext context) => Card(
      clipBehavior: Clip.antiAlias,
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Stack(children: [
          if (room.imageUrl.isNotEmpty)
            Image.network(room.imageUrl,
                width: double.infinity,
                height: 210,
                fit: BoxFit.cover,
                errorBuilder: (_, __, ___) => _imageFallback())
          else
            _imageFallback(),
          Positioned(
              left: 14,
              top: 14,
              child: DecoratedBox(
                  decoration: BoxDecoration(
                      color: Colors.white.withValues(alpha: .92),
                      borderRadius: BorderRadius.circular(20)),
                  child: Padding(
                      padding: const EdgeInsets.symmetric(
                          horizontal: 12, vertical: 7),
                      child: Text(room.type,
                          style: const TextStyle(
                              color: navy, fontWeight: FontWeight.w600)))))
        ]),
        Padding(
            padding: const EdgeInsets.all(18),
            child:
                Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(room.name,
                  style: const TextStyle(
                      fontSize: 21, fontWeight: FontWeight.w700, color: navy)),
              const SizedBox(height: 7),
              Text(room.description,
                  maxLines: 3,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(height: 1.4)),
              const SizedBox(height: 12),
              Wrap(spacing: 12, runSpacing: 6, children: [
                for (final feature in room.features.take(3))
                  Row(mainAxisSize: MainAxisSize.min, children: [
                    const Icon(Icons.check, size: 16, color: gold),
                    const SizedBox(width: 4),
                    Text(feature, style: const TextStyle(fontSize: 12))
                  ])
              ]),
              const SizedBox(height: 14),
              Row(children: [
                Expanded(
                    child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                      Text(
                          'Dès ${NumberFormat('#,##0.##', 'fr_FR').format(room.pricePerNight)} ${room.currency}',
                          style: const TextStyle(
                              fontWeight: FontWeight.w700,
                              color: navy,
                              fontSize: 16)),
                      Text(
                          room.availabilityKnown
                              ? (room.isAvailable
                                  ? '${room.availableCount} chambre(s) disponible(s)'
                                  : 'Indisponible sur ces dates')
                              : 'Choisissez vos dates pour vérifier',
                          style: TextStyle(
                              fontSize: 12,
                              color: room.availabilityKnown && !room.isAvailable
                                  ? Colors.red.shade700
                                  : Colors.black54))
                    ])),
                FilledButton(
                    onPressed: room.availabilityKnown && !room.isAvailable
                        ? null
                        : () => context.push('/reservation/${room.id}'),
                    child: const Text('Réserver'))
              ])
            ])),
      ]));
  Widget _imageFallback() => Container(
      width: double.infinity,
      height: 210,
      color: const Color(0xFFE8E1D3),
      child: const Center(child: Icon(Icons.hotel, size: 48, color: navy)));
}

class _Footer extends StatelessWidget {
  const _Footer();
  @override
  Widget build(BuildContext context) => Container(
      color: navy,
      width: double.infinity,
      padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 28),
      child: const Column(children: [
        Text('RIAD ATLAS',
            style: TextStyle(
                color: gold,
                letterSpacing: 2,
                fontWeight: FontWeight.bold,
                fontSize: 19)),
        SizedBox(height: 8),
        Text(
            'Quartier Atlas 2, Ifrane, Maroc  ·  +212 5 99 15 44 44  ·  CoinTranquille@gmail.com',
            textAlign: TextAlign.center,
            style: TextStyle(color: Colors.white)),
        SizedBox(height: 12),
        Text(
            'Projet scolaire fictif · données de démonstration locales · aucune réservation réelle',
            textAlign: TextAlign.center,
            style: TextStyle(color: Colors.white70, fontSize: 12)),
        SizedBox(height: 7),
        Text('© 2026 Riad Atlas',
            style: TextStyle(color: Colors.white70, fontSize: 12))
      ]));
}
