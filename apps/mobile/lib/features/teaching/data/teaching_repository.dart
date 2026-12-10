import 'package:intl/intl.dart';

import '../../../core/network/api_client.dart';
import '../domain/teaching.dart';

/// A teacher's lessons and students.
class TeachingRepository {
  TeachingRepository(this._api);

  final ApiClient _api;

  /// The lessons of [days] days from [from] (today by default).
  Future<TeacherLessons> lessons({DateTime? from, int days = 7}) async => TeacherLessons.fromJson(
    await _api.get('teacher/lessons', query: {if (from != null) 'from': DateFormat('yyyy-MM-dd').format(from), 'days': days}),
  );

  Future<List<TeacherStudent>> students() async => [
    for (final s in (await _api.get('teacher/students'))['data'] as List<dynamic>) TeacherStudent.fromJson(s as Map<String, dynamic>),
  ];
}
