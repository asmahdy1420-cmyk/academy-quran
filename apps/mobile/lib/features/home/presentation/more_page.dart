import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';

import '../../../core/auth/session_cubit.dart';
import '../../../core/config.dart';
import '../../../core/l10n/l10n.dart';
import '../../../shared/widgets/lms.dart';
import '../../quran/presentation/widgets/quran_entry.dart';

/// The account: who is signed in and where, the language, switching between accounts on this device and signing
/// out; for a teacher who examines, the Quran exams.
class MorePage extends StatelessWidget {
  const MorePage({this.teacher = false, super.key});

  final bool teacher;

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final session = context.watch<SessionCubit>();
    final state = session.state;
    final account = state.current;
    final others = state.accounts.where((a) => a.id != account?.id).toList();
    return Scaffold(
      appBar: AppBar(title: Text(l.navMore)),
      body: ListView(
        padding: pagePadding,
        children: [
          if (account != null)
            MenuGroup(
              children: [
                MenuRow(
                  icon: Icons.account_circle_outlined,
                  label: account.userName,
                  subtitle: account.academyName(state.locale),
                ),
              ],
            ),
          if (teacher) ...[const Gap(Space.l), const QuranExaminerGroup()],
          const Gap(Space.l),
          MenuGroup(
            title: l.settings,
            children: [
              MenuRow(
                key: const Key('language'),
                icon: Icons.translate_rounded,
                label: l.language,
                value: state.locale == 'ar' ? 'العربية' : 'English',
                onTap: () => session.setLocale(state.locale == 'ar' ? 'en' : 'ar'),
              ),
            ],
          ),
          if (others.isNotEmpty) ...[
            const Gap(Space.l),
            MenuGroup(
              title: l.otherAccounts,
              children: [
                for (final a in others)
                  MenuRow(
                    icon: Icons.swap_horiz_rounded,
                    label: a.userName,
                    subtitle: a.academyName(state.locale),
                    onTap: () => session.open(a.id),
                  ),
              ],
            ),
          ],
          const Gap(Space.l),
          MenuGroup(
            children: [
              MenuRow(key: const Key('sign-out'), icon: Icons.logout_rounded, label: l.signOut, danger: true, onTap: session.signOut),
            ],
          ),
          const Gap(Space.xl),
          Center(child: Text(productName(state.locale), style: context.type.caption)),
        ],
      ),
    );
  }
}
