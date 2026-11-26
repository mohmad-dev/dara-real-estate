import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../core/theme/app_tokens.dart';
import '../../data/models/staff_models.dart';
import '../../state/app_providers.dart';

class NotificationsTab extends ConsumerStatefulWidget {
  const NotificationsTab({super.key});

  @override
  ConsumerState<NotificationsTab> createState() => _NotificationsTabState();
}

class _NotificationsTabState extends ConsumerState<NotificationsTab> {
  late Future<List<StaffNotification>> _future;

  @override
  void initState() {
    super.initState();
    _future = _load();
  }

  Future<List<StaffNotification>> _load() async {
    final res = await ref.read(staffRepositoryProvider).fetchNotifications();
    return res.items;
  }

  Future<void> _markRead(StaffNotification n) async {
    if (!n.isUnread) return;
    await ref.read(staffRepositoryProvider).markNotificationRead(n.id);
    await ref.read(authProvider.notifier).refreshProfile();
    if (mounted) {
      setState(() => _future = _load());
    }
  }

  @override
  Widget build(BuildContext context) {
    return RefreshIndicator(
      color: AppTokens.emerald,
      onRefresh: () async {
        setState(() => _future = _load());
        await _future;
      },
      child: FutureBuilder<List<StaffNotification>>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const Center(
              child: CircularProgressIndicator(color: AppTokens.emerald),
            );
          }
          if (snapshot.hasError) {
            return Center(child: Text(snapshot.error.toString()));
          }
          final items = snapshot.data ?? const [];
          if (items.isEmpty) {
            return const Center(child: Text('لا توجد إشعارات حالياً.'));
          }

          return ListView.separated(
            padding: const EdgeInsets.all(16),
            itemCount: items.length,
            separatorBuilder: (context, index) => const SizedBox(height: 10),
            itemBuilder: (context, index) {
              final n = items[index];
              return Card(
                color: n.isUnread
                    ? AppTokens.emerald.withValues(alpha: 0.05)
                    : AppTokens.surface,
                child: ListTile(
                  onTap: () => _markRead(n),
                  leading: Icon(
                    n.isUnread
                        ? Icons.mark_email_unread_outlined
                        : Icons.notifications_none_rounded,
                    color: n.isUnread ? AppTokens.emerald : AppTokens.mutedInk,
                  ),
                  title: Text(
                    n.title,
                    style: TextStyle(
                      fontWeight:
                          n.isUnread ? FontWeight.w700 : FontWeight.w500,
                    ),
                  ),
                  subtitle: n.body != null ? Text(n.body!) : null,
                ),
              );
            },
          );
        },
      ),
    );
  }
}
