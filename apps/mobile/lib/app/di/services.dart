import 'package:flutter/widgets.dart';
import 'package:flutter_bloc/flutter_bloc.dart';

import '../../core/network/api_client.dart';
import '../../core/realtime/live.dart';
import '../../features/auth/data/auth_repository.dart';
import '../../features/dashboard/data/family_repository.dart';
import '../../features/hifz/data/hifz_repository.dart';
import '../../features/homework/data/homework_repository.dart';
import '../../features/live/data/live_repository.dart';
import '../../features/mushaf/data/mushaf_repository.dart';
import '../../features/quran/data/quran_repository.dart';
import '../../features/schedule/data/lessons_repository.dart';
import '../../features/teaching/data/teaching_repository.dart';

/// The repositories every screen reads from, over one API client.
class Services {
  Services(this.api)
    : auth = AuthRepository(api),
      family = FamilyRepository(api),
      lessons = LessonsRepository(api),
      homework = HomeworkRepository(api),
      teaching = TeachingRepository(api),
      hifz = HifzRepository(api),
      mushaf = MushafRepository(api),
      quran = QuranRepository(api),
      live = Live(source: LiveRepository(api), apiBaseUrl: api.dio.options.baseUrl);

  final ApiClient api;
  final AuthRepository auth;

  /// Who the family follows: the student themself, or a guardian's children.
  final FamilyRepository family;

  /// A learner's lessons (for their mushaf).
  final LessonsRepository lessons;

  /// Recordings sent and played back (a recited hifz page).
  final HomeworkRepository homework;

  /// A teacher's lessons and students.
  final TeachingRepository teaching;
  final HifzRepository hifz;

  /// A Quran lesson's shared mushaf and the mistakes notebook.
  final MushafRepository mushaf;

  /// The Quran program: plans and portions, lessons' results, exams and certificates.
  final QuranRepository quran;

  /// The person's own signals while the app is open (screens reload on them).
  final Live live;

  Widget provide({required Widget child}) => MultiRepositoryProvider(
    providers: [
      RepositoryProvider.value(value: this),
      RepositoryProvider.value(value: auth),
      RepositoryProvider.value(value: family),
      RepositoryProvider.value(value: lessons),
      RepositoryProvider.value(value: homework),
      RepositoryProvider.value(value: teaching),
      RepositoryProvider.value(value: hifz),
      RepositoryProvider.value(value: mushaf),
      RepositoryProvider.value(value: quran),
      RepositoryProvider.value(value: live),
    ],
    child: child,
  );
}
