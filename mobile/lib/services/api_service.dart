import 'dart:convert';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';

class ApiService {
  // Chrome on the same computer:
  static const String baseUrl = 'http://127.0.0.1:8000/api';

  static Future<String?> get token async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getString('auth_token');
  }

  static Future<dynamic> request(
    String method,
    String endpoint, {
    Map<String, dynamic>? data,
    bool auth = false,
  }) async {
    final uri = Uri.parse('$baseUrl/$endpoint');
    final savedToken = await token;

    final headers = {
      'Accept': 'application/json',
      'Content-Type': 'application/json',
      if (auth && savedToken != null)
        'Authorization': 'Bearer $savedToken',
    };

    late http.Response response;

    if (method == 'GET') {
      response = await http.get(uri, headers: headers);
    } else if (method == 'POST') {
      response = await http.post(
        uri,
        headers: headers,
        body: jsonEncode(data ?? {}),
      );
    } else if (method == 'PUT') {
      response = await http.put(
        uri,
        headers: headers,
        body: jsonEncode(data ?? {}),
      );
    } else {
      throw Exception('Unsupported request method');
    }

    dynamic result;

    try {
      result = jsonDecode(response.body);
    } catch (_) {
      result = {'message': response.body};
    }

    if (response.statusCode >= 200 &&
        response.statusCode < 300) {
      return result;
    }

    String message = 'Request failed (${response.statusCode})';

    if (result is Map) {
      message = result['message']?.toString() ?? message;

      if (result['errors'] is Map) {
        final errors = result['errors'] as Map;
        if (errors.isNotEmpty) {
          final first = errors.values.first;
          if (first is List && first.isNotEmpty) {
            message = first.first.toString();
          }
        }
      }
    }

    throw Exception(message);
  }

 
static List<dynamic> getList(dynamic result) {
  if (result is List) return result;

  if (result is Map) {
    // Competition API
    if (result['competitions'] is List) {
      return result['competitions'];
    }

    // Categories API
    if (result['categories'] is List) {
      return result['categories'];
    }

    // Other API responses
    if (result['data'] is List) {
      return result['data'];
    }

    if (result['data'] is Map) {
      return getList(result['data']);
    }
  }

  return [];
}


  static Future<void> saveToken(dynamic result) async {
    String? value;

    if (result is Map) {
      value = result['token']?.toString();

      if (value == null && result['data'] is Map) {
        value = result['data']['token']?.toString();
      }
    }

    if (value != null) {
      final prefs = await SharedPreferences.getInstance();
      await prefs.setString('auth_token', value);
    }
  }

  static Future<dynamic> login(
    String phone,
    String password,
  ) async {
    final result = await request(
      'POST',
      'login',
      data: {
        'phone': phone,
        'password': password,
      },
    );

    await saveToken(result);
    return result;
  }

  static Future<dynamic> register(
    String name,
    String phone,
    String password,
    String confirmation,
  ) async {
    final result = await request(
      'POST',
      'register',
      data: {
        'name': name,
        'phone': phone,
        'password': password,
        'password_confirmation': confirmation,
      },
    );

    await saveToken(result);
    return result;
  }

  static Future<dynamic> me() =>
      request('GET', 'me', auth: true);

  static Future<dynamic> categories() =>
      request('GET', 'categories');

  static Future<dynamic> competitions() =>
      request('GET', 'competitions');

  static Future<dynamic> myCompetitions() =>
      request('GET', 'my-competitions', auth: true);

  static Future<dynamic> payments() =>
      request('GET', 'my-payments', auth: true);

  static Future<dynamic> paymentInstructions(int id) =>
      request('GET', 'payment-instructions/$id', auth: true);

  static Future<dynamic> submitPayment(
    int competitionId,
    String reference,
  ) =>
      request(
        'POST',
        'payments',
        auth: true,
        data: {
          'competition_id': competitionId,
          'reference': reference,
        },
      );

  static Future<dynamic> startQuiz(int competitionId) =>
      request(
        'POST',
        'competitions/$competitionId/start',
        auth: true,
      );

  static Future<dynamic> submitQuiz(
  int attemptId,
  Map<String, dynamic> answers,
) {
  final formattedAnswers = answers.entries.map((entry) {
    return {
      'question_id': int.parse(entry.key),
      'selected_option_id': int.tryParse(entry.value.toString()),
    };
  }).toList();

  return request(
    'POST',
    'attempts/$attemptId/submit',
    auth: true,
    data: {'answers': formattedAnswers},
  );
}

  static Future<dynamic> leaderboard(int competitionId) =>
      request(
        'GET',
        'competitions/$competitionId/leaderboard',
      );

  static Future<dynamic> notifications() =>
      request('GET', 'notifications', auth: true);

  static Future<void> logout() async {
    try {
      await request('POST', 'logout', auth: true);
    } finally {
      final prefs = await SharedPreferences.getInstance();
      await prefs.remove('auth_token');
    }
  }
}