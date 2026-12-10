import '../../schedule/domain/lesson.dart';

List<Map<String, dynamic>> _list(Object? raw) => [for (final x in raw as List<dynamic>? ?? const []) x as Map<String, dynamic>];

/// A teacher's lessons over some days, on their own clock.
class TeacherLessons {
  const TeacherLessons({required this.from, required this.to, required this.count, required this.minutes, required this.lessons});

  factory TeacherLessons.fromJson(Map<String, dynamic> json) => TeacherLessons(
    from: DateTime.parse(json['from'] as String),
    to: DateTime.parse(json['to'] as String),
    count: (json['count'] as num?)?.toInt() ?? 0,
    minutes: (json['minutes'] as num?)?.toInt() ?? 0,
    lessons: _list(json['data']).map(Lesson.fromJson).toList(),
  );

  /// First and last day shown (dates on the teacher's calendar).
  final DateTime from;
  final DateTime to;
  final int count;
  final int minutes;
  final List<Lesson> lessons;
}

/// A student a teacher teaches: their enrollment (the hifz map's key), name and subject.
class TeacherStudent {
  const TeacherStudent({required this.enrollmentId, required this.student, required this.subject, required this.paused, this.here});

  factory TeacherStudent.fromJson(Map<String, dynamic> json) => TeacherStudent(
    enrollmentId: json['enrollment_id'] as String,
    student: json['student'] as String? ?? '',
    subject: json['subject'] as String? ?? '',
    paused: json['paused'] == true,
    here: json['here'] as String?,
  );

  final String enrollmentId;
  final String student;
  final String subject;
  final bool paused;

  /// Where they are in the course, in the API's words.
  final String? here;
}
