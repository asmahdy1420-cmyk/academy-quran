import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:go_router/go_router.dart';

import '../../core/auth/session_cubit.dart';
import '../../core/l10n/l10n.dart';
import '../../core/realtime/live.dart';
import '../../features/auth/presentation/pages/sign_in_page.dart';
import '../../features/dashboard/presentation/bloc/learner_cubit.dart';
import '../../features/hifz/presentation/hifz_page.dart';
import '../../features/hifz/presentation/student_hifz_page.dart';
import '../../features/home/presentation/family_mushaf_page.dart';
import '../../features/home/presentation/more_page.dart';
import '../../features/home/presentation/teacher_lessons_page.dart';
import '../../features/home/presentation/teacher_students_page.dart';
import '../../features/mushaf/presentation/mushaf_page.dart';
import '../../features/quran/presentation/examiner_page.dart';
import '../../features/quran/presentation/lesson_page.dart';
import '../../features/quran/presentation/quran_page.dart';
import 'areas.dart';
import 'shell.dart';
import 'transitions.dart';

/// Every screen and who may see it. The open account decides the area: students and guardians have the family's
/// (the hifz map and today's review, the mushaf and the mistakes notebook, the Quran plan), teachers the
/// teacher's (lessons with their Quran portions, students' hifz maps, the exams they examine). A location outside
/// the open account's area goes to its home; signing out goes to the sign-in screen.
GoRouter buildRouter(SessionCubit session) {
  GoRoute page(String path, Widget Function(GoRouterState s) build, {List<RouteBase> routes = const []}) =>
      GoRoute(path: path, pageBuilder: (_, s) => fadeScalePage(s, build(s)), routes: routes);

  StatefulShellBranch branch(String path, Widget Function(GoRouterState s) build, {List<RouteBase> routes = const []}) =>
      StatefulShellBranch(routes: [page(path, build, routes: routes)]);

  return GoRouter(
    initialLocation: '/splash',
    refreshListenable: _StreamListenable(session.stream),
    redirect: (context, state) {
      final s = session.state;
      final loc = state.matchedLocation;
      switch (s.status) {
        case SessionStatus.starting:
          return loc == '/splash' ? null : '/splash';
        case SessionStatus.signedOut:
          return loc == '/sign-in' ? null : '/sign-in';
        case SessionStatus.signedIn:
          final area = Area.of(s);
          if (loc == '/' || loc == '/splash' || loc == '/sign-in') return area.home;
          final elsewhere = Area.values.any((a) => a != area && loc.startsWith(a.prefix));
          // A place of an area the academy has off (the Quran itself) goes home rather than to a broken screen.
          return elsewhere || !s.modules.allows(loc) ? area.home : null;
      }
    },
    routes: [
      page('/splash', (_) => const _Splash()),
      page('/sign-in', (_) => const SignInPage()),
      // A Quran lesson's shared mushaf, over either area's tabs.
      page('/lessons/:id/mushaf', (s) => LessonMushafPage(lessonId: s.pathParameters['id']!)),
      // A Quran lesson's portion and record, from the lesson.
      page('/teach/lessons/:id/quran', (s) => QuranLessonPage(lessonId: s.pathParameters['id']!)),

      // Students and guardians: the hifz map, the mushaf and the notebook, the Quran plan, and More. A guardian
      // picks which child the tabs show; a student is their own learner.
      StatefulShellRoute(
        navigatorContainerBuilder: _branches,
        builder: (context, state, shell) => BlocProvider(
          create: (c) => LearnerCubit(
            c.read(),
            session.state.current?.isGuardian ?? false ? LearnerScope.family : LearnerScope.self,
            refreshOn: c.read<Live>().on({Live.learners}),
          )..load(),
          child: Builder(
            builder: (context) => AppShell(
              shell: shell,
              tabs: [
                ShellTab(Icons.auto_stories_outlined, Icons.auto_stories_rounded, context.l10n.navHifz),
                ShellTab(Icons.menu_book_outlined, Icons.menu_book_rounded, context.l10n.navMushaf),
                ShellTab(Icons.school_outlined, Icons.school_rounded, context.l10n.navQuran),
                ShellTab(Icons.more_horiz_rounded, Icons.more_horiz_rounded, context.l10n.navMore),
              ],
            ),
          ),
        ),
        branches: [
          branch('/family/hifz', (_) => const HifzPage()),
          branch('/family/mushaf', (_) => const FamilyMushafPage()),
          branch('/family/quran', (_) => const QuranPage(base: '/family/quran'), routes: [page('hifz', (_) => const HifzPage())]),
          branch('/family/more', (_) => const MorePage()),
        ],
      ),

      // Teachers: the week's lessons (each with its Quran portion and mushaf), students and their hifz maps, and
      // More (with the exams they examine).
      StatefulShellRoute(
        navigatorContainerBuilder: _branches,
        builder: (context, state, shell) => AppShell(
          shell: shell,
          tabs: [
            ShellTab(Icons.calendar_month_outlined, Icons.calendar_month_rounded, context.l10n.navLessons),
            ShellTab(Icons.groups_outlined, Icons.groups_rounded, context.l10n.navStudents),
            ShellTab(Icons.more_horiz_rounded, Icons.more_horiz_rounded, context.l10n.navMore),
          ],
        ),
        branches: [
          branch('/teach/lessons', (_) => const TeacherLessonsPage()),
          branch(
            '/teach/students',
            (_) => const TeacherStudentsPage(),
            routes: [page(':enrollment/hifz', (s) => StudentHifzPage(enrollmentId: s.pathParameters['enrollment']!))],
          ),
          branch('/teach/more', (_) => const MorePage(teacher: true), routes: [page('quran-exams', (_) => const QuranExaminerPage())]),
        ],
      ),
    ],
  );
}

Widget _branches(BuildContext context, StatefulNavigationShell shell, List<Widget> children) =>
    AnimatedBranches(index: shell.currentIndex, children: children);

/// While the saved accounts are read.
class _Splash extends StatelessWidget {
  const _Splash();

  @override
  Widget build(BuildContext context) => const Scaffold(body: Center(child: CircularProgressIndicator.adaptive()));
}

/// Re-runs the router's redirect whenever the session changes.
class _StreamListenable extends ChangeNotifier {
  _StreamListenable(Stream<Object?> stream) {
    _sub = stream.listen((_) => notifyListeners());
  }

  late final StreamSubscription<Object?> _sub;

  @override
  void dispose() {
    unawaited(_sub.cancel());
    super.dispose();
  }
}
