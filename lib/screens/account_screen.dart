import 'package:material_ui/material_ui.dart';
import 'package:go_router/go_router.dart';

import '../data/api_client.dart';
import '../main.dart' show authService, reservationRepository, navy;

class AccountScreen extends StatefulWidget {
  const AccountScreen({super.key});
  @override
  State<AccountScreen> createState() => _AccountScreenState();
}

class _AccountScreenState extends State<AccountScreen> {
  final _form = GlobalKey<FormState>();
  final _name = TextEditingController();
  final _email = TextEditingController();
  final _phone = TextEditingController();
  final _password = TextEditingController();
  bool registering = false;
  bool loading = false;
  String? error;
  @override
  void dispose() {
    _name.dispose();
    _email.dispose();
    _phone.dispose();
    _password.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_form.currentState!.validate()) return;
    setState(() {
      loading = true;
      error = null;
    });
    try {
      if (registering) {
        await authService.register(_name.text.trim(), _email.text.trim(),
            _phone.text.trim(), _password.text);
      } else {
        await authService.login(_email.text.trim(), _password.text);
      }
      if (authService.isSignedIn && !authService.isAdmin) {
        try {
          await reservationRepository.refresh();
        } on ApiException {
          // Account authentication remains valid if history retrieval fails.
        }
      }
      if (mounted) {
        context.go('/');
      }
    } on ApiException catch (e) {
      if (mounted) setState(() => error = e.message);
    } finally {
      if (mounted) setState(() => loading = false);
    }
  }

  Future<void> _logout() async {
    setState(() => loading = true);
    await authService.logout();
    if (mounted) {
      setState(() => loading = false);
      context.go('/');
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(
            title: const Text('Compte Riad Atlas'),
            leading: IconButton(
                onPressed: () => context.pop(),
                icon: const Icon(Icons.arrow_back))),
        body: AnimatedBuilder(
            animation: authService,
            builder: (context, _) =>
                authService.isSignedIn ? _signedIn() : _formView()),
      );

  Widget _signedIn() {
    final profile = authService.profile ?? const <String, dynamic>{};
    return Center(
        child: Padding(
            padding: const EdgeInsets.all(24),
            child: ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 440),
                child: Card(
                    child: Padding(
                        padding: const EdgeInsets.all(24),
                        child:
                            Column(mainAxisSize: MainAxisSize.min, children: [
                          const Icon(Icons.account_circle_outlined,
                              size: 54, color: navy),
                          const SizedBox(height: 12),
                          Text(profile['name'] as String? ?? 'Compte connecté',
                              style: const TextStyle(
                                  fontSize: 22,
                                  color: navy,
                                  fontWeight: FontWeight.bold)),
                          const SizedBox(height: 5),
                          Text(profile['email'] as String? ?? ''),
                          const SizedBox(height: 8),
                          Text(authService.isAdmin
                              ? 'Compte administrateur'
                              : 'Compte client'),
                          const SizedBox(height: 18),
                          if (!authService.isAdmin)
                            OutlinedButton.icon(
                                onPressed: () =>
                                    context.go('/mes-reservations'),
                                icon: const Icon(Icons.luggage_outlined),
                                label: const Text('Mes séjours')),
                          const SizedBox(height: 8),
                          FilledButton.icon(
                              onPressed: loading ? null : _logout,
                              icon: const Icon(Icons.logout),
                              label: Text(
                                  loading ? 'Déconnexion…' : 'Se déconnecter')),
                        ]))))));
  }

  Widget _formView() => Center(
      child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 480),
              child: Card(
                  child: Padding(
                      padding: const EdgeInsets.all(22),
                      child: Form(
                          key: _form,
                          child: Column(
                              crossAxisAlignment: CrossAxisAlignment.stretch,
                              children: [
                                Text(
                                    registering
                                        ? 'Créer un compte'
                                        : 'Connexion',
                                    style: const TextStyle(
                                        fontSize: 24,
                                        color: navy,
                                        fontWeight: FontWeight.bold)),
                                const SizedBox(height: 8),
                                const Text(
                                    'Un compte est nécessaire pour envoyer et retrouver vos demandes de démonstration.'),
                                const SizedBox(height: 20),
                                if (registering) ...[
                                  TextFormField(
                                      controller: _name,
                                      decoration: const InputDecoration(
                                          labelText: 'Nom complet'),
                                      validator: (value) =>
                                          (value?.trim().length ?? 0) < 2
                                              ? 'Saisissez votre nom.'
                                              : null),
                                  const SizedBox(height: 12),
                                  TextFormField(
                                      controller: _phone,
                                      keyboardType: TextInputType.phone,
                                      decoration: const InputDecoration(
                                          labelText: 'Téléphone'),
                                      validator: (value) =>
                                          (value?.trim().length ?? 0) < 7
                                              ? 'Saisissez un numéro valide.'
                                              : null),
                                  const SizedBox(height: 12),
                                ],
                                TextFormField(
                                    controller: _email,
                                    keyboardType: TextInputType.emailAddress,
                                    decoration: const InputDecoration(
                                        labelText: 'Adresse e-mail'),
                                    validator: (value) =>
                                        value != null && value.contains('@')
                                            ? null
                                            : 'Saisissez un e-mail valide.'),
                                const SizedBox(height: 12),
                                TextFormField(
                                    controller: _password,
                                    obscureText: true,
                                    decoration: const InputDecoration(
                                        labelText: 'Mot de passe'),
                                    validator: (value) =>
                                        (value?.length ?? 0) < 12
                                            ? '12 caractères minimum.'
                                            : null),
                                if (error != null)
                                  Padding(
                                      padding: const EdgeInsets.only(top: 12),
                                      child: Text(error!,
                                          style: TextStyle(
                                              color: Theme.of(context)
                                                  .colorScheme
                                                  .error))),
                                const SizedBox(height: 18),
                                FilledButton(
                                    onPressed: loading ? null : _submit,
                                    child: Text(loading
                                        ? 'Veuillez patienter…'
                                        : registering
                                            ? 'Créer mon compte'
                                            : 'Se connecter')),
                                TextButton(
                                    onPressed: loading
                                        ? null
                                        : () => setState(() {
                                              registering = !registering;
                                              error = null;
                                            }),
                                    child: Text(registering
                                        ? 'J’ai déjà un compte'
                                        : 'Créer un compte')),
                              ])))))));
}
