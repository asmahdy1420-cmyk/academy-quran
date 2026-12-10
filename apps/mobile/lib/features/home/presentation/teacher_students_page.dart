import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:go_router/go_router.dart';

import '../../../core/l10n/l10n.dart';
import '../../../core/realtime/live.dart';
import '../../../core/state/load_cubit.dart';
import '../../../shared/widgets/load_view.dart';
import '../../../shared/widgets/lms.dart';
import '../../teaching/data/teaching_repository.dart';
import '../../teaching/domain/teaching.dart';

/// A teacher's students: each opens their hifz map and mistakes notebook.
class TeacherStudentsPage extends StatelessWidget {
  const TeacherStudentsPage({super.key});

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    return Scaffold(
      appBar: AppBar(title: Text(l.navStudents)),
      body: BlocProvider(
        create: (c) =>
            LoadCubit<List<TeacherStudent>>(c.read<TeachingRepository>().students, refreshOn: c.read<Live>().on({Live.lessons}))..load(),
        child: LoadView<List<TeacherStudent>>(
          skeleton: const SkeletonList(count: 4),
          builder: (context, students) => ListView(
            padding: pagePadding,
            children: [
              if (students.isEmpty) EmptyState(title: l.teacherStudentsNone, icon: Icons.groups_rounded),
              if (students.isNotEmpty)
                MenuGroup(
                  children: [
                    for (final s in students)
                      MenuRow(
                        key: Key('student-${s.enrollmentId}'),
                        icon: Icons.person_outline_rounded,
                        label: s.student,
                        subtitle: [s.subject, if (s.paused) l.paused].where((x) => x.isNotEmpty).join(' · '),
                        onTap: () => context.push('/teach/students/${s.enrollmentId}/hifz'),
                      ),
                  ],
                ),
            ],
          ),
        ),
      ),
    );
  }
}
