import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'dart:async';
import 'services/api_service.dart';
import 'theme/app_theme.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  runApp(const QuizArenaApp());
}

class QuizArenaApp extends StatelessWidget {
  const QuizArenaApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'Quiz Arena',
      debugShowCheckedModeBanner: false,
      theme: AppTheme.light,
      home: const StartupScreen(),
    );
  }
}

// --------------------------------------------------
// HELPERS
// --------------------------------------------------

String valueOf(dynamic value, [String fallback = '']) {
  return value?.toString() ?? fallback;
}

int idOf(dynamic item) {
  if (item is! Map) return 0;
  return int.tryParse(
        valueOf(item['id'] ?? item['competition_id']),
      ) ??
      0;
}

String moneyOf(dynamic item) {
  if (item is! Map) return '';
  return valueOf(
    item['entry_fee'] ??
        item['price'] ??
        item['amount'],
    '0',
  );
}

dynamic unwrap(dynamic result) {
  if (result is Map && result['data'] != null) {
    return result['data'];
  }
  return result;
}

// --------------------------------------------------
// STARTUP
// --------------------------------------------------

class StartupScreen extends StatefulWidget {
  const StartupScreen({super.key});

  @override
  State<StartupScreen> createState() => _StartupScreenState();
}

class _StartupScreenState extends State<StartupScreen> {
  bool loading = true;
  bool loggedIn = false;

  @override
  void initState() {
    super.initState();
    checkLogin();
  }

  Future<void> checkLogin() async {
    try {
      final savedToken = await ApiService.token;

      if (savedToken != null) {
        await ApiService.me();
        loggedIn = true;
      }
    } catch (_) {
      loggedIn = false;
    }

    if (!mounted) return;

    setState(() => loading = false);
  }

  @override
  Widget build(BuildContext context) {
    if (loading) {
      return const Scaffold(
        body: Center(child: CircularProgressIndicator()),
      );
    }

    return loggedIn ? const MainScreen() : const AuthScreen();
  }
}

// --------------------------------------------------
// AUTHENTICATION
// --------------------------------------------------

class AuthScreen extends StatefulWidget {
  const AuthScreen({super.key});

  @override
  State<AuthScreen> createState() => _AuthScreenState();
}

class _AuthScreenState extends State<AuthScreen> {
  final name = TextEditingController();
  final phone = TextEditingController();
  final password = TextEditingController();
  final confirmation = TextEditingController();

  bool registering = false;
  bool loading = false;
  bool hidePassword = true;

  Future<void> authenticate() async {
    if (phone.text.trim().isEmpty ||
        password.text.isEmpty) {
      showMessage('Enter your phone number and password.');
      return;
    }

    if (registering) {
      if (name.text.trim().isEmpty) {
        showMessage('Enter your name.');
        return;
      }

      if (password.text != confirmation.text) {
        showMessage('Passwords do not match.');
        return;
      }
    }

    setState(() => loading = true);

    try {
      if (registering) {
        await ApiService.register(
          name.text.trim(),
          phone.text.trim(),
          password.text,
          confirmation.text,
        );
      } else {
        await ApiService.login(
          phone.text.trim(),
          password.text,
        );
      }

      if (!mounted) return;

      Navigator.pushReplacement(
        context,
        MaterialPageRoute(
          builder: (_) => const MainScreen(),
        ),
      );
    } catch (e) {
      showMessage(e.toString().replaceFirst('Exception: ', ''));
    } finally {
      if (mounted) setState(() => loading = false);
    }
  }

  void showMessage(String message) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(message)),
    );
  }

  @override
  void dispose() {
    name.dispose();
    phone.dispose();
    password.dispose();
    confirmation.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(26),
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 430),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  const SizedBox(height: 25),
                  Container(
                    height: 85,
                    width: 85,
                    decoration: BoxDecoration(
                      color: AppTheme.navy,
                      borderRadius: BorderRadius.circular(25),
                    ),
                    child: const Icon(
                      Icons.emoji_events_rounded,
                      size: 48,
                      color: AppTheme.cyan,
                    ),
                  ),
                  const SizedBox(height: 24),
                  const Text(
                    'QUIZ ARENA',
                    style: TextStyle(
                      fontSize: 30,
                      fontWeight: FontWeight.w900,
                      color: AppTheme.navy,
                      letterSpacing: 1.5,
                    ),
                  ),
                  const SizedBox(height: 8),
                  Text(
                    registering
                        ? 'Create your account and start competing.'
                        : 'Challenge yourself. Compete. Win.',
                    style: const TextStyle(color: Colors.grey),
                  ),
                  const SizedBox(height: 35),

                  if (registering) ...[
                    TextField(
                      controller: name,
                      decoration: const InputDecoration(
                        labelText: 'Full name',
                        prefixIcon: Icon(Icons.person_outline),
                      ),
                    ),
                    const SizedBox(height: 15),
                  ],

                  TextField(
                    controller: phone,
                    keyboardType: TextInputType.phone,
                    decoration: const InputDecoration(
                      labelText: 'Phone number',
                      prefixIcon: Icon(Icons.phone_outlined),
                    ),
                  ),
                  const SizedBox(height: 15),

                  TextField(
                    controller: password,
                    obscureText: hidePassword,
                    decoration: InputDecoration(
                      labelText: 'Password',
                      prefixIcon: const Icon(Icons.lock_outline),
                      suffixIcon: IconButton(
                        onPressed: () {
                          setState(() {
                            hidePassword = !hidePassword;
                          });
                        },
                        icon: Icon(
                          hidePassword
                              ? Icons.visibility
                              : Icons.visibility_off,
                        ),
                      ),
                    ),
                  ),

                  if (registering) ...[
                    const SizedBox(height: 15),
                    TextField(
                      controller: confirmation,
                      obscureText: true,
                      decoration: const InputDecoration(
                        labelText: 'Confirm password',
                        prefixIcon: Icon(Icons.lock_outline),
                      ),
                    ),
                  ],

                  const SizedBox(height: 25),

                  ElevatedButton(
                    onPressed: loading ? null : authenticate,
                    child: loading
                        ? const CircularProgressIndicator(
                            color: Colors.white,
                          )
                        : Text(
                            registering ? 'CREATE ACCOUNT' : 'LOGIN',
                          ),
                  ),

                  const SizedBox(height: 15),

                  TextButton(
                    onPressed: loading
                        ? null
                        : () {
                            setState(() {
                              registering = !registering;
                            });
                          },
                    child: Text(
                      registering
                          ? 'Already have an account? Login'
                          : 'New to Quiz Arena? Create account',
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}

// --------------------------------------------------
// MAIN NAVIGATION
// --------------------------------------------------

class MainScreen extends StatefulWidget {
  const MainScreen({super.key});

  @override
  State<MainScreen> createState() => _MainScreenState();
}

class _MainScreenState extends State<MainScreen> {
  int selected = 0;

  final pages = const [
    DashboardScreen(),
    MyCompetitionsScreen(),
    PaymentsScreen(),
    ProfileScreen(),
  ];

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: IndexedStack(
        index: selected,
        children: pages,
      ),
      bottomNavigationBar: NavigationBar(
        selectedIndex: selected,
        onDestinationSelected: (index) {
          setState(() => selected = index);
        },
        destinations: const [
          NavigationDestination(
            icon: Icon(Icons.home_outlined),
            selectedIcon: Icon(Icons.home),
            label: 'Home',
          ),
          NavigationDestination(
            icon: Icon(Icons.emoji_events_outlined),
            selectedIcon: Icon(Icons.emoji_events),
            label: 'My Games',
          ),
          NavigationDestination(
            icon: Icon(Icons.account_balance_wallet_outlined),
            label: 'Payments',
          ),
          NavigationDestination(
            icon: Icon(Icons.person_outline),
            label: 'Profile',
          ),
        ],
      ),
    );
  }
}

// --------------------------------------------------
// DASHBOARD
// --------------------------------------------------

class DashboardScreen extends StatefulWidget {
  const DashboardScreen({super.key});

  @override
  State<DashboardScreen> createState() => _DashboardScreenState();
}

class _DashboardScreenState extends State<DashboardScreen> {
  bool loading = true;
  String? error;

  List<dynamic> categories = [];
  List<dynamic> competitions = [];

  String selectedCategory = 'All';

  @override
  void initState() {
    super.initState();
    loadDashboard();
  }

  Future<void> loadDashboard() async {
    setState(() {
      loading = true;
      error = null;
    });

    try {
      final results = await Future.wait([
        ApiService.categories(),
        ApiService.competitions(),
      ]);

      categories = ApiService.getList(results[0]);
      competitions = ApiService.getList(results[1]);
    } catch (e) {
      error = e.toString().replaceFirst('Exception: ', '');
    }

    if (mounted) setState(() => loading = false);
  }

  List<dynamic> get filteredCompetitions {
    if (selectedCategory == 'All') return competitions;

    return competitions.where((competition) {
      final category = competition['category'];

      final categoryName = category is Map
          ? valueOf(category['name'])
          : valueOf(
              competition['category_name'] ?? category,
            );

      return categoryName == selectedCategory;
    }).toList();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text(
          'Quiz Arena',
          style: TextStyle(fontWeight: FontWeight.w900),
        ),
        actions: [
          IconButton(
            onPressed: () {
              Navigator.push(
                context,
                MaterialPageRoute(
                  builder: (_) => const NotificationsScreen(),
                ),
              );
            },
            icon: const Icon(Icons.notifications_none),
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: loadDashboard,
        child: loading
            ? const Center(child: CircularProgressIndicator())
            : error != null
                ? ListView(
                    children: [
                      const SizedBox(height: 150),
                      Center(child: Text(error!)),
                      TextButton(
                        onPressed: loadDashboard,
                        child: const Text('Retry'),
                      ),
                    ],
                  )
                : ListView(
                    padding: const EdgeInsets.all(18),
                    children: [
                      Container(
                        padding: const EdgeInsets.all(22),
                        decoration: BoxDecoration(
                          borderRadius: BorderRadius.circular(22),
                          gradient: const LinearGradient(
                            colors: [
                              AppTheme.navy,
                              AppTheme.teal,
                            ],
                          ),
                        ),
                        child: const Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              'READY TO PLAY?',
                              style: TextStyle(
                                color: AppTheme.cyan,
                                fontWeight: FontWeight.bold,
                                letterSpacing: 1.5,
                              ),
                            ),
                            SizedBox(height: 12),
                            Text(
                              'Your next victory starts here.',
                              style: TextStyle(
                                color: Colors.white,
                                fontSize: 23,
                                fontWeight: FontWeight.bold,
                              ),
                            ),
                            SizedBox(height: 8),
                            Text(
                              'Join competitions and prove your knowledge.',
                              style: TextStyle(color: Colors.white70),
                            ),
                          ],
                        ),
                      ),

                      const SizedBox(height: 28),

                      const Text(
                        'Categories',
                        style: TextStyle(
                          fontSize: 20,
                          fontWeight: FontWeight.bold,
                          color: AppTheme.navy,
                        ),
                      ),

                      const SizedBox(height: 14),

                      SizedBox(
                        height: 43,
                        child: ListView(
                          scrollDirection: Axis.horizontal,
                          children: [
                            categoryChip('All'),
                            ...categories.map((category) {
                              return categoryChip(
                                valueOf(category['name']),
                              );
                            }),
                          ],
                        ),
                      ),

                      const SizedBox(height: 27),

                      Row(
                        mainAxisAlignment:
                            MainAxisAlignment.spaceBetween,
                        children: [
                          const Text(
                            'Available competitions',
                            style: TextStyle(
                              fontSize: 19,
                              fontWeight: FontWeight.bold,
                              color: AppTheme.navy,
                            ),
                          ),
                          IconButton(
                            onPressed: loadDashboard,
                            icon: const Icon(Icons.refresh),
                          ),
                        ],
                      ),

                      if (filteredCompetitions.isEmpty)
                        const Padding(
                          padding: EdgeInsets.all(30),
                          child: Center(
                            child: Text(
                              'No competitions available yet.',
                            ),
                          ),
                        ),

                      ...filteredCompetitions.map(
                        (competition) => CompetitionCard(
                          competition: competition,
                        ),
                      ),
                    ],
                  ),
      ),
    );
  }

  Widget categoryChip(String label) {
    final active = selectedCategory == label;

    return Padding(
      padding: const EdgeInsets.only(right: 8),
      child: ChoiceChip(
        label: Text(label),
        selected: active,
        onSelected: (_) {
          setState(() => selectedCategory = label);
        },
        selectedColor: AppTheme.navy,
        labelStyle: TextStyle(
          color: active ? Colors.white : AppTheme.navy,
          fontWeight: FontWeight.w600,
        ),
      ),
    );
  }
}

// --------------------------------------------------
// COMPETITION CARD
// --------------------------------------------------

class CompetitionCard extends StatelessWidget {
  final dynamic competition;

  const CompetitionCard({
    super.key,
    required this.competition,
  });

  @override
  Widget build(BuildContext context) {
    final title = valueOf(
      competition['title'] ?? competition['name'],
      'Quiz Competition',
    );

    final category = competition['category'];

    final categoryName = category is Map
        ? valueOf(category['name'], 'Competition')
        : valueOf(
            competition['category_name'] ?? category,
            'Competition',
          );

    final fee = moneyOf(competition);

    return Container(
      margin: const EdgeInsets.only(bottom: 15),
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: Colors.grey.shade200),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                height: 45,
                width: 45,
                decoration: BoxDecoration(
                  color: AppTheme.teal.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(13),
                ),
                child: const Icon(
                  Icons.emoji_events,
                  color: AppTheme.teal,
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      title,
                      style: const TextStyle(
                        fontWeight: FontWeight.bold,
                        fontSize: 16,
                        color: AppTheme.navy,
                      ),
                    ),
                    Text(
                      categoryName,
                      style: const TextStyle(color: Colors.grey),
                    ),
                  ],
                ),
              ),
            ],
          ),

          const SizedBox(height: 16),

          Row(
            children: [
              const Icon(
                Icons.payments_outlined,
                size: 18,
                color: AppTheme.teal,
              ),
              const SizedBox(width: 6),
              Text('Entry fee: $fee ETB'),
            ],
          ),

          const SizedBox(height: 15),

          ElevatedButton(
            onPressed: () {
              Navigator.push(
                context,
                MaterialPageRoute(
                  builder: (_) => CompetitionDetailsScreen(
                    competition: competition,
                  ),
                ),
              );
            },
            child: const Text('VIEW COMPETITION'),
          ),
        ],
      ),
    );
  }
}

// --------------------------------------------------
// COMPETITION DETAILS
// --------------------------------------------------

class CompetitionDetailsScreen extends StatelessWidget {
  final dynamic competition;

  const CompetitionDetailsScreen({
    super.key,
    required this.competition,
  });

  @override
  Widget build(BuildContext context) {
    final id = idOf(competition);

    return Scaffold(
      appBar: AppBar(title: const Text('Competition details')),
      body: ListView(
        padding: const EdgeInsets.all(22),
        children: [
          const Icon(
            Icons.emoji_events,
            size: 85,
            color: AppTheme.teal,
          ),
          const SizedBox(height: 20),
          Text(
            valueOf(
              competition['title'] ?? competition['name'],
              'Quiz Competition',
            ),
            textAlign: TextAlign.center,
            style: const TextStyle(
              fontSize: 25,
              fontWeight: FontWeight.bold,
              color: AppTheme.navy,
            ),
          ),
          const SizedBox(height: 20),
          detailRow('Entry fee', '${moneyOf(competition)} ETB'),
          detailRow(
            'Duration',
            '${valueOf(competition['duration_minutes'], 'Not specified')} minutes',
          ),
          detailRow(
            'Start',
            valueOf(competition['starts_at'], 'Not specified'),
          ),
          detailRow(
            'End',
            valueOf(competition['ends_at'], 'Not specified'),
          ),
          const SizedBox(height: 25),
          const Text(
            'Competition rules',
            style: TextStyle(
              fontWeight: FontWeight.bold,
              fontSize: 18,
            ),
          ),
          const SizedBox(height: 10),
          const Text(
            '• One official completed attempt per competition.\n'
            '• Your first completed official attempt determines your score.\n'
            '• Practice attempts do not affect the leaderboard.\n'
            '• Payment approval is required before competition access.',
            style: TextStyle(height: 1.8),
          ),
          const SizedBox(height: 30),
          ElevatedButton(
            onPressed: id == 0
                ? null
                : () {
                    Navigator.push(
                      context,
                      MaterialPageRoute(
                        builder: (_) => PaymentScreen(
                          competition: competition,
                        ),
                      ),
                    );
                  },
            child: const Text('CONTINUE TO PAYMENT'),
          ),
        ],
      ),
    );
  }

  Widget detailRow(String label, String value) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 10),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(label, style: const TextStyle(color: Colors.grey)),
          Flexible(
            child: Text(
              value,
              textAlign: TextAlign.right,
              style: const TextStyle(fontWeight: FontWeight.bold),
            ),
          ),
        ],
      ),
    );
  }
}

// --------------------------------------------------
// PAYMENT
// --------------------------------------------------

class PaymentScreen extends StatefulWidget {
  final dynamic competition;

  const PaymentScreen({
    super.key,
    required this.competition,
  });

  @override
  State<PaymentScreen> createState() => _PaymentScreenState();
}

class _PaymentScreenState extends State<PaymentScreen> {
  final reference = TextEditingController();
  bool loading = false;

  Future<void> submit() async {
    if (reference.text.trim().isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Enter your Telebirr transaction reference.'),
        ),
      );
      return;
    }

    setState(() => loading = true);

    try {
      await ApiService.submitPayment(
        idOf(widget.competition),
        reference.text.trim(),
      );

      if (!mounted) return;

      showDialog(
        context: context,
        barrierDismissible: false,
        builder: (_) => AlertDialog(
          icon: const Icon(
            Icons.check_circle,
            color: Colors.green,
            size: 55,
          ),
          title: const Text('Payment submitted'),
          content: const Text(
            'Your payment request has been submitted. '
            'Your competition access will be available after admin approval.',
          ),
          actions: [
            TextButton(
              onPressed: () {
                Navigator.pop(context);
                Navigator.pop(context);
              },
              child: const Text('DONE'),
            ),
          ],
        ),
      );
    } catch (e) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            e.toString().replaceFirst('Exception: ', ''),
          ),
        ),
      );
    } finally {
      if (mounted) setState(() => loading = false);
    }
  }

  @override
  void dispose() {
    reference.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final fee = moneyOf(widget.competition);

    return Scaffold(
      appBar: AppBar(title: const Text('Competition payment')),
      body: ListView(
        padding: const EdgeInsets.all(22),
        children: [
          const Icon(
            Icons.account_balance_wallet,
            size: 70,
            color: AppTheme.teal,
          ),
          const SizedBox(height: 20),
          const Text(
            'Pay with Telebirr',
            textAlign: TextAlign.center,
            style: TextStyle(
              fontSize: 24,
              fontWeight: FontWeight.bold,
              color: AppTheme.navy,
            ),
          ),
          const SizedBox(height: 25),
          paymentInfo('Payment number', '0989900755'),
          paymentInfo('Amount', '$fee ETB'),
          paymentInfo('Competition', valueOf(
            widget.competition['title'] ??
                widget.competition['name'],
            'Quiz Competition',
          )),
          const SizedBox(height: 25),
          const Text(
            'Payment instructions',
            style: TextStyle(fontWeight: FontWeight.bold),
          ),
          const SizedBox(height: 10),
          const Text(
            '1. Send the entry fee using Telebirr.\n'
            '2. Save your transaction receipt.\n'
            '3. Send the receipt to our Telegram account.\n'
            '4. Enter your transaction reference below.\n'
            '5. Wait for administrator approval.',
            style: TextStyle(height: 1.8),
          ),
          const SizedBox(height: 20),
          const Text(
            'Telegram: @Auto_phileeee',
            style: TextStyle(
              color: AppTheme.teal,
              fontWeight: FontWeight.bold,
            ),
          ),
          const SizedBox(height: 25),
          TextField(
            controller: reference,
            decoration: const InputDecoration(
              labelText: 'Telebirr transaction reference',
              prefixIcon: Icon(Icons.receipt_long),
            ),
          ),
          const SizedBox(height: 22),
          ElevatedButton(
            onPressed: loading ? null : submit,
            child: loading
                ? const CircularProgressIndicator(color: Colors.white)
                : const Text('SUBMIT PAYMENT REFERENCE'),
          ),
        ],
      ),
    );
  }

  Widget paymentInfo(String label, String value) {
    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(15),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(13),
      ),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(label, style: const TextStyle(color: Colors.grey)),
          Flexible(
            child: Text(
              value,
              style: const TextStyle(
                fontWeight: FontWeight.bold,
                color: AppTheme.navy,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

// --------------------------------------------------
// MY COMPETITIONS
// --------------------------------------------------

class MyCompetitionsScreen extends StatefulWidget {
  const MyCompetitionsScreen({super.key});

  @override
  State<MyCompetitionsScreen> createState() =>
      _MyCompetitionsScreenState();
}

class _MyCompetitionsScreenState
    extends State<MyCompetitionsScreen> {
  bool loading = true;
  List<dynamic> items = [];
  String? error;

  @override
  void initState() {
    super.initState();
    load();
  }

  Future<void> load() async {
    setState(() {
      loading = true;
      error = null;
    });

    try {
      items = ApiService.getList(
        await ApiService.myCompetitions(),
      );
    } catch (e) {
      error = e.toString();
    }

    if (mounted) setState(() => loading = false);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('My competitions')),
      body: loading
          ? const Center(child: CircularProgressIndicator())
          : error != null
              ? Center(child: Text(error!))
              : RefreshIndicator(
                  onRefresh: load,
                  child: items.isEmpty
                      ? ListView(
                          children: const [
                            SizedBox(height: 160),
                            Center(
                              child: Text(
                                'You have no competition access yet.',
                              ),
                            ),
                          ],
                        )
                      : ListView.builder(
                          padding: const EdgeInsets.all(18),
                          itemCount: items.length,
                          itemBuilder: (context, index) {
                            final item = items[index];

                            final competition =
                                item['competition'] is Map
                                    ? item['competition']
                                    : item;

                            final status = valueOf(
                              item['status'] ??
                                  item['payment_status'],
                              'pending',
                            );

                            final approved =
                                status.toLowerCase() == 'approved';

                            return Card(
                              margin: const EdgeInsets.only(bottom: 12),
                              child: ListTile(
                                title: Text(
                                  valueOf(
                                    competition['title'] ??
                                        competition['name'],
                                    'Competition',
                                  ),
                                ),
                                subtitle: Text('Status: $status'),
                                trailing: Icon(
                                  approved
                                      ? Icons.check_circle
                                      : Icons.hourglass_top,
                                  color: approved
                                      ? Colors.green
                                      : Colors.orange,
                                ),
                                onTap: approved
                                    ? () {
                                        Navigator.push(
                                          context,
                                          MaterialPageRoute(
                                            builder: (_) => QuizScreen(
                                              competitionId:
                                                  idOf(competition),
                                            ),
                                          ),
                                        );
                                      }
                                    : null,
                              ),
                            );
                          },
                        ),
                ),
    );
  }
}

// --------------------------------------------------
// QUIZ SCREEN
// --------------------------------------------------




class QuizScreen extends StatefulWidget {
  final int competitionId;

  const QuizScreen({
    super.key,
    required this.competitionId,
  });

  @override
  State<QuizScreen> createState() => _QuizScreenState();
}

class _QuizScreenState extends State<QuizScreen> {
  bool loading = true;
  bool submitting = false;
  String? error;

  int attemptId = 0;
  int currentQuestion = 0;
  int remainingSeconds = 0;

  Timer? _countdownTimer;
  DateTime? _deadline;

  List<dynamic> questions = [];
  final Map<String, dynamic> answers = {};

  @override
  void initState() {
    super.initState();
    start();
  }

  @override
  void dispose() {
    _countdownTimer?.cancel();
    super.dispose();
  }

  Future<void> start() async {
    try {
      final result =
          unwrap(await ApiService.startQuiz(widget.competitionId));

      if (result is Map) {
        attemptId = int.tryParse(valueOf(
          result['attempt_id'] ??
              result['id'] ??
              result['attempt']?['id'],
        )) ?? 0;

        final rawQuestions =
            result['questions'] ?? result['attempt']?['questions'];

        questions = rawQuestions is List ? rawQuestions : [];

        final duration = int.tryParse(
              valueOf(result['duration_minutes'], '30'),
            ) ??
            30;

        final startedAtString = result['started_at']?.toString();

        final startedAt = startedAtString != null
            ? DateTime.tryParse(startedAtString)
            : null;

        final actualStart = startedAt ?? DateTime.now();

        _deadline = actualStart.add(
          Duration(minutes: duration),
        );

        remainingSeconds = _deadline!
            .difference(DateTime.now())
            .inSeconds;

        if (remainingSeconds < 0) {
          remainingSeconds = 0;
        }
      }

      if (attemptId == 0 || questions.isEmpty) {
        throw Exception(
          'The quiz response did not contain an attempt ID and questions.',
        );
      }

      if (remainingSeconds == 0) {
        WidgetsBinding.instance.addPostFrameCallback((_) {
          if (mounted) submit(automatic: true);
        });
      } else {
        startTimer();
      }
    } catch (e) {
      error = e.toString().replaceFirst('Exception: ', '');
    }

    if (mounted) {
      setState(() => loading = false);
    }
  }

  void startTimer() {
    _countdownTimer?.cancel();

    _countdownTimer = Timer.periodic(
      const Duration(seconds: 1),
      (timer) {
        if (!mounted || _deadline == null || submitting) return;

        final seconds = _deadline!
            .difference(DateTime.now())
            .inSeconds;

        setState(() {
          remainingSeconds = seconds > 0 ? seconds : 0;
        });

        if (remainingSeconds <= 0) {
          timer.cancel();
          submit(automatic: true);
        }
      },
    );
  }

  String get formattedTime {
    final minutes = remainingSeconds ~/ 60;
    final seconds = remainingSeconds % 60;

    return '${minutes.toString().padLeft(2, '0')}:'
        '${seconds.toString().padLeft(2, '0')}';
  }

  Future<void> submit({bool automatic = false}) async {
    if (submitting) return;

    if (!automatic && answers.length < questions.length) {
      final confirm = await showDialog<bool>(
        context: context,
        barrierDismissible: false,
        builder: (dialogContext) => AlertDialog(
          title: const Text('Unanswered Questions'),
          content: Text(
            'You have not answered '
            '${questions.length - answers.length} question(s).\n\n'
            'Unanswered questions will be marked incorrect. '
            'Do you still want to submit?',
          ),
          actions: [
            TextButton(
              onPressed: () =>
                  Navigator.pop(dialogContext, false),
              child: const Text('GO BACK'),
            ),
            ElevatedButton(
              onPressed: () =>
                  Navigator.pop(dialogContext, true),
              child: const Text('SUBMIT ANYWAY'),
            ),
          ],
        ),
      );

      if (confirm != true) return;
    }

    if (!mounted) return;

    setState(() => submitting = true);

    _countdownTimer?.cancel();

    try {
      final result = await ApiService.submitQuiz(
        attemptId,
        answers,
      );

      if (!mounted) return;

      final data = unwrap(result);

      showDialog(
        context: context,
        barrierDismissible: false,
        builder: (dialogContext) => AlertDialog(
          title: const Text('Quiz Submitted!'),
          content: Text(
            'Your quiz has been submitted successfully.\n\n'
            'Score: ${valueOf(data['score'], '0')}\n'
            'Correct: ${valueOf(data['correct'], '0')}\n'
            'Wrong: ${valueOf(data['wrong'], '0')}\n'
            'Unanswered: ${valueOf(data['unanswered'], '0')}',
          ),
          actions: [
            TextButton(
              onPressed: () {
                Navigator.pop(dialogContext);
                Navigator.pop(context);
              },
              child: const Text('FINISH'),
            ),
          ],
        ),
      );
    } catch (e) {
      if (!mounted) return;

      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('Submission failed: $e'),
        ),
      );

      // Allow the user to retry submission.
      if (_deadline != null &&
          _deadline!.isAfter(DateTime.now())) {
        startTimer();
      }
    } finally {
      if (mounted) {
        setState(() => submitting = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    if (loading) {
      return const Scaffold(
        body: Center(child: CircularProgressIndicator()),
      );
    }

    if (error != null) {
      return Scaffold(
        appBar: AppBar(title: const Text('Quiz')),
        body: Center(child: Text(error!)),
      );
    }

    final question = questions[currentQuestion];

    final options =
        question['options'] ?? question['question_options'] ?? [];

    final questionId = valueOf(question['id']);

    return Scaffold(
      appBar: AppBar(
        title: Text(
          'Question ${currentQuestion + 1}/${questions.length}',
        ),
        actions: [
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16),
            child: Center(
              child: Row(
                children: [
                  Icon(
                    Icons.timer,
                    color: remainingSeconds <= 60
                        ? Colors.red
                        : null,
                  ),
                  const SizedBox(width: 6),
                  Text(
                    formattedTime,
                    style: TextStyle(
                      fontWeight: FontWeight.bold,
                      color: remainingSeconds <= 60
                          ? Colors.red
                          : null,
                    ),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
      body: Padding(
        padding: const EdgeInsets.all(20),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            LinearProgressIndicator(
              value: (currentQuestion + 1) / questions.length,
            ),
            const SizedBox(height: 20),

            Text(
              'QUESTION ${currentQuestion + 1}',
              style: Theme.of(context).textTheme.titleSmall,
            ),

            const SizedBox(height: 12),

            Text(
              valueOf(
                question['question_text'] ??
                    question['question'] ??
                    question['text'],
              ),
              style: Theme.of(context).textTheme.titleLarge,
            ),

            const SizedBox(height: 20),

            Expanded(
              child: ListView(
                children: (options as List).map<Widget>((option) {
                  final optionId = valueOf(option['id']);

                  return RadioListTile<String>(
                    title: Text(
                      valueOf(
                        option['option_text'] ??
                            option['text'] ??
                            option['label'],
                      ),
                    ),
                    value: optionId,
                    groupValue: answers[questionId]?.toString(),
                    onChanged: submitting
                        ? null
                        : (value) {
                            setState(() {
                              answers[questionId] = value;
                            });
                          },
                  );
                }).toList(),
              ),
            ),

            Row(
              children: [
                if (currentQuestion > 0)
                  Expanded(
                    child: OutlinedButton(
                      onPressed: submitting
                          ? null
                          : () {
                              setState(() {
                                currentQuestion--;
                              });
                            },
                      child: const Text('PREVIOUS'),
                    ),
                  ),

                if (currentQuestion > 0)
                  const SizedBox(width: 12),

                Expanded(
                  child: ElevatedButton(
                    onPressed: submitting
                        ? null
                        : () {
                            if (currentQuestion < questions.length - 1) {
                              setState(() {
                                currentQuestion++;
                              });
                            } else {
                              submit();
                            }
                          },
                    child: submitting
                        ? const SizedBox(
                            width: 20,
                            height: 20,
                            child: CircularProgressIndicator(
                              strokeWidth: 2,
                            ),
                          )
                        : Text(
                            currentQuestion < questions.length - 1
                                ? 'NEXT'
                                : 'SUBMIT',
                          ),
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}


// --------------------------------------------------
// PAYMENTS HISTORY
// --------------------------------------------------

class PaymentsScreen extends StatefulWidget {
  const PaymentsScreen({super.key});

  @override
  State<PaymentsScreen> createState() => _PaymentsScreenState();
}

class _PaymentsScreenState extends State<PaymentsScreen> {
  bool loading = true;
  List<dynamic> items = [];

  @override
  void initState() {
    super.initState();
    load();
  }

  Future<void> load() async {
    setState(() => loading = true);

    try {
      items = ApiService.getList(
        await ApiService.payments(),
      );
    } catch (_) {
      items = [];
    }

    if (mounted) setState(() => loading = false);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Payment history')),
      body: loading
          ? const Center(child: CircularProgressIndicator())
          : RefreshIndicator(
              onRefresh: load,
              child: items.isEmpty
                  ? ListView(
                      children: const [
                        SizedBox(height: 160),
                        Center(child: Text('No payment records yet.')),
                      ],
                    )
                  : ListView.builder(
                      padding: const EdgeInsets.all(18),
                      itemCount: items.length,
                      itemBuilder: (context, index) {
                        final item = items[index];

                        return Card(
                          child: ListTile(
                            leading: const Icon(
                              Icons.receipt_long,
                              color: AppTheme.teal,
                            ),
                            title: Text(
                              '${valueOf(item['amount'], '0')} ETB',
                            ),
                            subtitle: Text(
                              'Reference: ${valueOf(item['reference'] ?? item['transaction_reference'])}\n'
                              'Status: ${valueOf(item['status'], 'Pending')}',
                            ),
                          ),
                        );
                      },
                    ),
            ),
    );
  }
}

// --------------------------------------------------
// LEADERBOARD
// --------------------------------------------------

class LeaderboardScreen extends StatefulWidget {
  final int competitionId;

  const LeaderboardScreen({
    super.key,
    required this.competitionId,
  });

  @override
  State<LeaderboardScreen> createState() =>
      _LeaderboardScreenState();
}

class _LeaderboardScreenState extends State<LeaderboardScreen> {
  bool loading = true;
  List<dynamic> players = [];

  @override
  void initState() {
    super.initState();
    load();
  }

  Future<void> load() async {
    try {
      players = ApiService.getList(
        await ApiService.leaderboard(widget.competitionId),
      );
    } catch (_) {
      players = [];
    }

    if (mounted) setState(() => loading = false);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Leaderboard')),
      body: loading
          ? const Center(child: CircularProgressIndicator())
          : players.isEmpty
              ? const Center(child: Text('No leaderboard results yet.'))
              : ListView.builder(
                  itemCount: players.length,
                  itemBuilder: (context, index) {
                    final player = players[index];

                    return ListTile(
                      leading: CircleAvatar(
                        backgroundColor: AppTheme.navy,
                        child: Text(
                          '${index + 1}',
                          style: const TextStyle(color: Colors.white),
                        ),
                      ),
                      title: Text(
                        valueOf(
                          player['user']?['name'] ??
                              player['name'] ??
                              player['user_name'],
                          'Player',
                        ),
                      ),
                      trailing: Text(
                        '${valueOf(player['score'], '0')} pts',
                        style: const TextStyle(
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                    );
                  },
                ),
    );
  }
}

// --------------------------------------------------
// NOTIFICATIONS
// --------------------------------------------------

class NotificationsScreen extends StatefulWidget {
  const NotificationsScreen({super.key});

  @override
  State<NotificationsScreen> createState() =>
      _NotificationsScreenState();
}

class _NotificationsScreenState
    extends State<NotificationsScreen> {
  bool loading = true;
  List<dynamic> items = [];

  @override
  void initState() {
    super.initState();
    load();
  }

  Future<void> load() async {
    try {
      items = ApiService.getList(
        await ApiService.notifications(),
      );
    } catch (_) {
      items = [];
    }

    if (mounted) setState(() => loading = false);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Notifications')),
      body: loading
          ? const Center(child: CircularProgressIndicator())
          : items.isEmpty
              ? const Center(child: Text('No notifications yet.'))
              : ListView.builder(
                  itemCount: items.length,
                  itemBuilder: (context, index) {
                    final item = items[index];

                    return ListTile(
                      leading: const Icon(
                        Icons.notifications,
                        color: AppTheme.teal,
                      ),
                      title: Text(
                        valueOf(item['title'], 'Notification'),
                      ),
                      subtitle: Text(
                        valueOf(item['message']),
                      ),
                    );
                  },
                ),
    );
  }
}

// --------------------------------------------------
// PROFILE
// --------------------------------------------------

class ProfileScreen extends StatefulWidget {
  const ProfileScreen({super.key});

  @override
  State<ProfileScreen> createState() => _ProfileScreenState();
}

class _ProfileScreenState extends State<ProfileScreen> {
  bool loading = true;
  Map<String, dynamic> user = {};

  @override
  void initState() {
    super.initState();
    load();
  }

  Future<void> load() async {
    try {
      final result = unwrap(await ApiService.me());

      if (result is Map) {
        user = Map<String, dynamic>.from(
          result['user'] is Map ? result['user'] : result,
        );
      }
    } catch (_) {}

    if (mounted) setState(() => loading = false);
  }

  Future<void> logout() async {
    await ApiService.logout();

    if (!mounted) return;

    Navigator.pushAndRemoveUntil(
      context,
      MaterialPageRoute(
        builder: (_) => const AuthScreen(),
      ),
      (_) => false,
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('My profile')),
      body: loading
          ? const Center(child: CircularProgressIndicator())
          : ListView(
              padding: const EdgeInsets.all(22),
              children: [
                const CircleAvatar(
                  radius: 45,
                  backgroundColor: AppTheme.navy,
                  child: Icon(
                    Icons.person,
                    color: Colors.white,
                    size: 48,
                  ),
                ),
                const SizedBox(height: 20),
                Text(
                  valueOf(user['name'], 'Quiz Arena Player'),
                  textAlign: TextAlign.center,
                  style: const TextStyle(
                    fontSize: 22,
                    fontWeight: FontWeight.bold,
                    color: AppTheme.navy,
                  ),
                ),
                const SizedBox(height: 8),
                Text(
                  valueOf(user['phone']),
                  textAlign: TextAlign.center,
                  style: const TextStyle(color: Colors.grey),
                ),
                const SizedBox(height: 35),
                ListTile(
                  leading: const Icon(Icons.emoji_events),
                  title: const Text('Leaderboard'),
                  onTap: () {
                    // Open a leaderboard after selecting a competition.
                    ScaffoldMessenger.of(context).showSnackBar(
                      const SnackBar(
                        content: Text(
                          'Open a competition to view its leaderboard.',
                        ),
                      ),
                    );
                  },
                ),
                const Divider(),
                ListTile(
                  leading: const Icon(Icons.refresh),
                  title: const Text('Refresh profile'),
                  onTap: load,
                ),
                const Divider(),
                ListTile(
                  leading: const Icon(
                    Icons.logout,
                    color: Colors.red,
                  ),
                  title: const Text(
                    'Logout',
                    style: TextStyle(color: Colors.red),
                  ),
                  onTap: logout,
                ),
              ],
            ),
    );
  }
}