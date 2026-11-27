import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../core/l10n/app_strings.dart';
import '../../core/theme/app_tokens.dart';
import '../../core/widgets/brand_mark.dart';
import '../../data/models/staff_models.dart';
import '../../state/app_providers.dart';
import 'customers_tab.dart';
import 'inquiries_tab.dart';
import 'matches_tab.dart';
import 'notifications_tab.dart';
import 'viewings_tab.dart';

class StaffHubScreen extends ConsumerWidget {
  const StaffHubScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final authState = ref.watch(authProvider);

    return authState.when(
      loading: () => const Scaffold(
        body: Center(
          child: CircularProgressIndicator(color: AppTokens.emerald),
        ),
      ),
      error: (err, _) => StaffLoginView(initialError: err.toString()),
      data: (user) {
        if (user == null) {
          return const StaffLoginView();
        }
        return _AuthenticatedStaffShell(user: user);
      },
    );
  }
}

class StaffLoginView extends ConsumerStatefulWidget {
  const StaffLoginView({super.key, this.initialError});

  final String? initialError;

  @override
  ConsumerState<StaffLoginView> createState() => _StaffLoginViewState();
}

class _StaffLoginViewState extends ConsumerState<StaffLoginView> {
  final _formKey = GlobalKey<FormState>();
  final _emailCtrl = TextEditingController();
  final _passwordCtrl = TextEditingController();
  bool _submitting = false;

  @override
  void dispose() {
    _emailCtrl.dispose();
    _passwordCtrl.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;
    setState(() => _submitting = true);
    await ref.read(authProvider.notifier).login(
          email: _emailCtrl.text.trim(),
          password: _passwordCtrl.text,
        );
    if (mounted) {
      setState(() => _submitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final authError = ref.watch(authProvider).error?.toString() ?? widget.initialError;

    return Scaffold(
      appBar: AppBar(title: const Text(AppStrings.staffHubTitle)),
      body: ListView(
        padding: const EdgeInsets.all(20),
        children: [
          Container(
            decoration: BoxDecoration(
              color: AppTokens.obsidian,
              borderRadius: BorderRadius.circular(18),
            ),
            padding: const EdgeInsets.all(20),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const BrandMark(size: 56, fullLockup: true),
                const SizedBox(height: 14),
                Text(
                  AppStrings.staffLoginTitle,
                  style: Theme.of(context).textTheme.titleLarge?.copyWith(
                        color: Colors.white,
                        fontWeight: FontWeight.w700,
                      ),
                ),
                const SizedBox(height: 6),
                Text(
                  AppStrings.staffLoginSubtitle,
                  style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                        color: Colors.white70,
                      ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 20),
          Card(
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Form(
                key: _formKey,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    TextFormField(
                      controller: _emailCtrl,
                      keyboardType: TextInputType.emailAddress,
                      textDirection: TextDirection.ltr,
                      decoration: const InputDecoration(
                        labelText: AppStrings.emailLabel,
                        prefixIcon: Icon(Icons.email_outlined),
                      ),
                      validator: (v) =>
                          (v == null || !v.contains('@')) ? AppStrings.emailLabel : null,
                    ),
                    const SizedBox(height: 12),
                    TextFormField(
                      controller: _passwordCtrl,
                      obscureText: true,
                      textDirection: TextDirection.ltr,
                      decoration: const InputDecoration(
                        labelText: AppStrings.passwordLabel,
                        prefixIcon: Icon(Icons.lock_outline),
                      ),
                      validator: (v) =>
                          (v == null || v.isEmpty) ? AppStrings.passwordLabel : null,
                    ),
                    if (authError != null && authError.isNotEmpty) ...[
                      const SizedBox(height: 10),
                      Text(
                        authError,
                        style: const TextStyle(color: AppTokens.danger),
                      ),
                    ],
                    const SizedBox(height: 16),
                    FilledButton(
                      onPressed: _submitting ? null : _submit,
                      child: _submitting
                          ? const SizedBox(
                              width: 18,
                              height: 18,
                              child: CircularProgressIndicator(
                                strokeWidth: 2,
                                color: Colors.white,
                              ),
                            )
                          : const Text(AppStrings.loginButton),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _AuthenticatedStaffShell extends ConsumerWidget {
  const _AuthenticatedStaffShell({required this.user});

  final StaffUser user;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final roleLabel =
        user.roles.map((r) => r.label).join(' • ');

    return DefaultTabController(
      length: 5,
      child: Scaffold(
        appBar: AppBar(
          title: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(user.name),
              if (roleLabel.isNotEmpty)
                Text(
                  roleLabel,
                  style: Theme.of(context).textTheme.bodySmall?.copyWith(
                        color: AppTokens.brassDark,
                        fontSize: 11,
                      ),
                ),
            ],
          ),
          actions: [
            IconButton(
              tooltip: AppStrings.logoutButton,
              onPressed: () => ref.read(authProvider.notifier).logout(),
              icon: const Icon(Icons.logout_rounded),
            ),
          ],
          bottom: TabBar(
            isScrollable: true,
            labelColor: AppTokens.emerald,
            indicatorColor: AppTokens.emerald,
            tabs: [
              const Tab(text: AppStrings.staffCustomersTab),
              const Tab(text: AppStrings.staffInquiriesTab),
              const Tab(text: AppStrings.staffViewingsTab),
              const Tab(text: AppStrings.staffMatchesTab),
              Tab(
                text: user.unreadNotificationsCount > 0
                    ? '${AppStrings.staffNotificationsTab} (${user.unreadNotificationsCount})'
                    : AppStrings.staffNotificationsTab,
              ),
            ],
          ),
        ),
        body: const TabBarView(
          children: [
            CustomersTab(),
            InquiriesTab(),
            ViewingsTab(),
            MatchesTab(),
            NotificationsTab(),
          ],
        ),
      ),
    );
  }
}
