import 'package:flutter/material.dart';

import '../../../app/theme/app_theme.dart';
import '../../../shared/widgets/lms.dart';
import '../../schedule/domain/lesson.dart';

/// One lesson in a list: when, what and with whom, and the ways from it ([actions]: the lesson's mushaf, its
/// Quran portion) under it.
class LessonTile extends StatelessWidget {
  const LessonTile({required this.lesson, this.actions = const [], super.key});

  final Lesson lesson;
  final List<Widget> actions;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return LmsCard(
      key: Key('lesson-${lesson.id}'),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const IconBadge(Icons.event_rounded, size: 40),
              const Gap(Space.m),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(lesson.subject, style: context.type.cardTitle),
                    const Gap(Space.xs),
                    Text(
                      [if (lesson.startsAt.label.isNotEmpty) lesson.startsAt.label, if (lesson.withName.isNotEmpty) lesson.withName].join(' · '),
                      style: context.type.caption,
                    ),
                  ],
                ),
              ),
              if (lesson.statusLabel.isNotEmpty) Text(lesson.statusLabel, style: context.type.caption.copyWith(color: c.muted)),
            ],
          ),
          if (actions.isNotEmpty) ...[
            const Gap(Space.s),
            Wrap(spacing: Space.s, runSpacing: Space.s, children: actions),
          ],
        ],
      ),
    );
  }
}

/// A small outlined button under a lesson.
Widget lessonAction(BuildContext context, String label, VoidCallback onPressed, {IconData icon = Icons.menu_book_rounded}) =>
    OutlinedButton.icon(onPressed: onPressed, icon: Icon(icon, size: 18), label: Text(label));
