import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';

import '../../../core/l10n/l10n.dart';
import '../../../core/realtime/live.dart';
import '../../../core/state/load_cubit.dart';
import '../../../shared/widgets/load_view.dart';
import '../../../shared/widgets/lms.dart';
import '../../dashboard/presentation/bloc/learner_cubit.dart';
import '../../dashboard/presentation/widgets/learner_switcher.dart';
import '../../mushaf/presentation/widgets/mistakes_notebook.dart';
import '../../mushaf/presentation/widgets/mushaf_entry.dart';
import '../../schedule/data/lessons_repository.dart';
import '../../schedule/domain/lesson.dart';
import 'lesson_tile.dart';

/// The learner's mushaf: their coming lessons, each opening its shared mushaf when it has one, and the mistakes
/// notebook (the words marked in lessons, to review).
class FamilyMushafPage extends StatelessWidget {
  const FamilyMushafPage({super.key});

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final learners = context.watch<LearnerCubit>().state;
    final family = context.read<LearnerCubit>().scope == LearnerScope.family;
    final learnerId = context.learnerId();
    return Scaffold(
      appBar: AppBar(title: Text(l.navMushaf)),
      body: family && !learners.loaded
          ? const Center(child: CircularProgressIndicator.adaptive())
          : BlocProvider(
              key: ValueKey(learnerId),
              create: (c) => LoadCubit<LessonList>(
                () => c.read<LessonsRepository>().family(learnerId: learnerId),
                refreshOn: c.read<Live>().on({Live.lessons}),
              )..load(),
              child: LoadView<LessonList>(
                skeleton: const SkeletonList(count: 3),
                builder: (context, list) {
                  final lessons = list.lessons.where((x) => !x.cancelled).toList();
                  return ListView(
                    padding: pagePadding,
                    children: [
                      const LearnerSwitcher(padding: EdgeInsets.zero),
                      const Gap(Space.s),
                      SectionHeader(l.mushafLessons),
                      if (lessons.isEmpty)
                        Padding(
                          padding: const EdgeInsets.symmetric(vertical: Space.m),
                          child: Text(l.mushafLessonsNone, style: context.type.caption),
                        ),
                      for (final lesson in lessons) ...[
                        LessonTile(
                          lesson: lesson,
                          actions: [
                            if (mushafWorthAsking(lesson, next: lesson == lessons.first))
                              MushafEntry(lessonId: lesson.id, builder: (context, label, open) => lessonAction(context, label, open)),
                          ],
                        ),
                        const Gap(Space.s),
                      ],
                      const Gap(Space.l),
                      MistakesNotebook(read: (repo) => repo.book(learnerId: learnerId)),
                    ],
                  );
                },
              ),
            ),
    );
  }
}
