import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';

import '../../../core/l10n/l10n.dart';
import '../../../core/realtime/live.dart';
import '../../../core/state/load_cubit.dart';
import '../../../shared/widgets/load_view.dart';
import '../../../shared/widgets/lms.dart';
import '../../mushaf/presentation/widgets/mushaf_entry.dart';
import '../../quran/presentation/widgets/quran_entry.dart';
import '../../teaching/data/teaching_repository.dart';
import '../../teaching/domain/teaching.dart';
import 'lesson_tile.dart';

/// A teacher's lessons of the coming week: each one following a Quran plan opens its portion (to record the
/// result), and one with a mushaf opens it.
class TeacherLessonsPage extends StatelessWidget {
  const TeacherLessonsPage({super.key});

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    return Scaffold(
      appBar: AppBar(title: Text(l.navLessons)),
      body: BlocProvider(
        create: (c) => LoadCubit<TeacherLessons>(() => c.read<TeachingRepository>().lessons(), refreshOn: c.read<Live>().on({Live.lessons}))
          ..load(),
        child: LoadView<TeacherLessons>(
          skeleton: const SkeletonList(count: 3),
          builder: (context, week) {
            final lessons = week.lessons.where((x) => !x.cancelled).toList();
            if (lessons.isEmpty) {
              return ListView(
                padding: pagePadding,
                children: [EmptyState(title: l.teacherLessonsNone, icon: Icons.event_available_rounded)],
              );
            }
            return ListView(
              padding: pagePadding,
              children: [
                for (final lesson in lessons) ...[
                  LessonTile(
                    lesson: lesson,
                    actions: [
                      QuranLessonEntry(lessonId: lesson.id, builder: (context, label, open) => lessonAction(context, label, open)),
                      if (mushafWorthAsking(lesson, next: lesson == lessons.first))
                        MushafEntry(
                          lessonId: lesson.id,
                          builder: (context, label, open) => lessonAction(context, label, open, icon: Icons.auto_stories_rounded),
                        ),
                    ],
                  ),
                  const Gap(Space.s),
                ],
              ],
            );
          },
        ),
      ),
    );
  }
}
