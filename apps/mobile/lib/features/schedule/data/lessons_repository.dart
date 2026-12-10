import '../../../core/network/api_client.dart';
import '../domain/lesson.dart';

/// A learner's lessons: the coming ones, or [past] ones.
class LessonsRepository {
  LessonsRepository(this._api);

  final ApiClient _api;

  Future<LessonList> family({String? learnerId, bool past = false}) async =>
      LessonList.fromJson(await _api.get('family/lessons', query: {'learner_id': ?learnerId, if (past) 'when': 'past'}));
}
