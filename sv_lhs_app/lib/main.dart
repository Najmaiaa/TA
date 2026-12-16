import 'dart:math' as math;
import 'package:flutter/material.dart';

void main() {
  runApp(const LovraApp());
}

class LovraApp extends StatelessWidget {
  const LovraApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'Lovra - Monitoring Lobster RAS',
      debugShowCheckedModeBanner: false,
      theme: ThemeData(
        useMaterial3: true,
        scaffoldBackgroundColor: const Color(0xFFF4F6FB),
        colorScheme: ColorScheme.fromSeed(
          seedColor: const Color(0xFF2563EB),
          primary: const Color(0xFF2563EB),
          surface: Colors.white,
        ),
        fontFamily: 'Roboto',
      ),
      home: const LovraAuthGate(),
    );
  }
}

class LovraAuthGate extends StatefulWidget {
  const LovraAuthGate({super.key});

  @override
  State<LovraAuthGate> createState() => _LovraAuthGateState();
}

class _LovraAuthGateState extends State<LovraAuthGate> {
  Map<String, String>? _loggedInUser;

  static const Map<String, Map<String, String>> _demoUsers = {
    'admin@lovra.com': {'name': 'Admin LOVRA', 'password': 'dummy_hash_1', 'role': 'admin'},
    'operator1@lovra.com': {'name': 'Operator 1', 'password': 'dummy_hash_2', 'role': 'operator'},
    'operator2@lovra.com': {'name': 'Operator 2', 'password': 'dummy_hash_3', 'role': 'operator'},
    'viewer1@lovra.com': {'name': 'Viewer 1', 'password': 'dummy_hash_4', 'role': 'viewer'},
    'viewer2@lovra.com': {'name': 'Viewer 2', 'password': 'dummy_hash_5', 'role': 'viewer'},
  };

  String? _handleLogin(String email, String password) {
    final normalized = email.trim().toLowerCase();
    final found = _demoUsers[normalized];
    if (found == null || found['password'] != password) {
      return 'Email atau password tidak sesuai.';
    }
    setState(() {
      _loggedInUser = {
        'name': found['name']!,
        'email': normalized,
        'role': found['role']!,
      };
    });
    return null;
  }

  void _handleLogout() {
    setState(() => _loggedInUser = null);
  }

  @override
  Widget build(BuildContext context) {
    if (_loggedInUser == null) {
      return LovraLoginPage(onLogin: _handleLogin);
    }
    return DashboardResponsiveShell(
      userName: _loggedInUser!['name']!,
      userEmail: _loggedInUser!['email']!,
      userRole: _loggedInUser!['role']!,
      onLogout: _handleLogout,
    );
  }
}

class LovraLoginPage extends StatefulWidget {
  final String? Function(String email, String password) onLogin;
  const LovraLoginPage({super.key, required this.onLogin});

  @override
  State<LovraLoginPage> createState() => _LovraLoginPageState();
}

class _LovraLoginPageState extends State<LovraLoginPage> {
  final _emailController = TextEditingController();
  final _passwordController = TextEditingController();
  bool _obscurePassword = true;
  String? _errorText;

  @override
  void dispose() {
    _emailController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  void _submit() {
    final err = widget.onLogin(_emailController.text, _passwordController.text);
    setState(() => _errorText = err);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFF4F6FB),
      body: Center(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(24),
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 400),
            child: Container(
              padding: const EdgeInsets.all(28),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(20),
                border: Border.all(color: const Color(0xFFE2E8F0)),
                boxShadow: [
                  BoxShadow(
                    color: const Color(0xFF1E3A8A).withOpacity(0.08),
                    blurRadius: 24,
                    offset: const Offset(0, 10),
                  ),
                ],
              ),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Row(
                    children: const [
                      LobsterLogo(size: 36),
                      SizedBox(width: 10),
                      Text(
                        'Lovra',
                        style: TextStyle(fontSize: 24, fontWeight: FontWeight.w800, color: Color(0xFF1E293B)),
                      ),
                    ],
                  ),
                  const SizedBox(height: 18),
                  const Text('Masuk ke Dashboard', style: TextStyle(fontSize: 20, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 6),
                  const Text(
                    'Gunakan akun dari tabel users database lovra.',
                    style: TextStyle(fontSize: 13, color: Color(0xFF64748B)),
                  ),
                  const SizedBox(height: 18),
                  if (_errorText != null) ...[
                    Container(
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: const Color(0xFFFEF2F2),
                        borderRadius: BorderRadius.circular(10),
                        border: Border.all(color: const Color(0xFFFECACA)),
                      ),
                      child: Text(_errorText!, style: const TextStyle(color: Color(0xFFB91C1C), fontSize: 13)),
                    ),
                    const SizedBox(height: 14),
                  ],
                  TextField(
                    controller: _emailController,
                    keyboardType: TextInputType.emailAddress,
                    decoration: InputDecoration(
                      labelText: 'Email',
                      hintText: 'admin@lovra.com',
                      border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                    ),
                  ),
                  const SizedBox(height: 14),
                  TextField(
                    controller: _passwordController,
                    obscureText: _obscurePassword,
                    decoration: InputDecoration(
                      labelText: 'Password',
                      border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                      suffixIcon: IconButton(
                        icon: Icon(_obscurePassword ? Icons.visibility_outlined : Icons.visibility_off_outlined),
                        onPressed: () => setState(() => _obscurePassword = !_obscurePassword),
                      ),
                    ),
                  ),
                  const SizedBox(height: 18),
                  ElevatedButton(
                    onPressed: _submit,
                    style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF2563EB),
                      foregroundColor: Colors.white,
                      padding: const EdgeInsets.symmetric(vertical: 14),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                    ),
                    child: const Text('Masuk ke Dashboard', style: TextStyle(fontWeight: FontWeight.w700)),
                  ),
                  const SizedBox(height: 14),
                  Wrap(
                    spacing: 8,
                    children: [
                      ActionChip(
                        label: const Text('Admin'),
                        onPressed: () {
                          _emailController.text = 'admin@lovra.com';
                          _passwordController.text = 'dummy_hash_1';
                        },
                      ),
                      ActionChip(
                        label: const Text('Operator 1'),
                        onPressed: () {
                          _emailController.text = 'operator1@lovra.com';
                          _passwordController.text = 'dummy_hash_2';
                        },
                      ),
                    ],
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

/// Responsive Shell: Switch between Desktop/Tablet Sidebar and Mobile Bottom Navigation
class DashboardResponsiveShell extends StatefulWidget {
  final String userName;
  final String userEmail;
  final String userRole;
  final VoidCallback onLogout;

  const DashboardResponsiveShell({
    super.key,
    required this.userName,
    required this.userEmail,
    required this.userRole,
    required this.onLogout,
  });

  @override
  State<DashboardResponsiveShell> createState() => _DashboardResponsiveShellState();
}

class _DashboardResponsiveShellState extends State<DashboardResponsiveShell> {
  int _selectedIndex = 0;

  final List<String> _navTitles = [
    'Dashboard',
    'Monitoring',
    'Riwayat',
    'Pengaturan',
    'Akun',
  ];

  final List<IconData> _navIcons = [
    Icons.home_rounded,
    Icons.speed_rounded,
    Icons.history_rounded,
    Icons.settings_rounded,
    Icons.person_rounded,
  ];

  @override
  Widget build(BuildContext context) {
    return LayoutBuilder(
      builder: (context, constraints) {
        final isMobile = constraints.maxWidth < 800;

        if (isMobile) {
          // MOBILE VIEW with Bottom Navigation Bar
          return Scaffold(
            appBar: AppBar(
              backgroundColor: Colors.white,
              elevation: 0,
              scrolledUnderElevation: 1,
              title: Row(
                children: [
                  const LobsterLogo(size: 28),
                  const SizedBox(width: 8),
                  const Text(
                    'Lovra',
                    style: TextStyle(
                      color: Color(0xFF1E293B),
                      fontWeight: FontWeight.w800,
                      fontSize: 20,
                    ),
                  ),
                ],
              ),
              actions: [
                IconButton(
                  icon: const Icon(Icons.settings_outlined, color: Color(0xFF64748B)),
                  onPressed: () => setState(() => _selectedIndex = 3),
                ),
                Stack(
                  children: [
                    IconButton(
                      icon: const Icon(Icons.notifications_outlined, color: Color(0xFF64748B)),
                      onPressed: () => _showAlertDetailDialog(context),
                    ),
                    Positioned(
                      right: 12,
                      top: 12,
                      child: Container(
                        width: 8,
                        height: 8,
                        decoration: const BoxDecoration(
                          color: Color(0xFFF43F5E),
                          shape: BoxShape.circle,
                        ),
                      ),
                    ),
                  ],
                ),
                Padding(
                  padding: const EdgeInsets.only(right: 4),
                  child: CircleAvatar(
                    radius: 16,
                    backgroundColor: const Color(0xFFE2E8F0),
                    child: const Icon(Icons.person, color: Color(0xFF64748B), size: 20),
                  ),
                ),
                IconButton(
                  tooltip: 'Keluar / Logout',
                  icon: const Icon(Icons.logout_rounded, color: Color(0xFFDC2626)),
                  onPressed: widget.onLogout,
                ),
              ],
            ),
            body: _buildCurrentView(),
            bottomNavigationBar: NavigationBar(
              selectedIndex: _selectedIndex,
              onDestinationSelected: (idx) => setState(() => _selectedIndex = idx),
              backgroundColor: Colors.white,
              elevation: 4,
              destinations: List.generate(
                _navTitles.length,
                (i) => NavigationDestination(
                  icon: Icon(_navIcons[i]),
                  selectedIcon: Icon(_navIcons[i], color: const Color(0xFF2563EB)),
                  label: _navTitles[i],
                ),
              ),
            ),
          );
        } else {
          // DESKTOP & TABLET VIEW with Sidebar
          return Scaffold(
            body: Row(
              children: [
                // Sidebar
                Container(
                  width: 220,
                  color: Colors.white,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const SizedBox(height: 28),
                      Padding(
                        padding: const EdgeInsets.symmetric(horizontal: 20),
                        child: Row(
                          children: const [
                            LobsterLogo(size: 34),
                            SizedBox(width: 10),
                            Text(
                              'Lovra',
                              style: TextStyle(
                                fontSize: 24,
                                fontWeight: FontWeight.w800,
                                color: Color(0xFF1E293B),
                                letterSpacing: -0.5,
                              ),
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(height: 36),
                      // Nav Links
                      Expanded(
                        child: ListView.separated(
                          padding: const EdgeInsets.symmetric(horizontal: 14),
                          itemCount: _navTitles.length,
                          separatorBuilder: (_, __) => const SizedBox(height: 6),
                          itemBuilder: (context, idx) {
                            final isActive = _selectedIndex == idx;
                            return Material(
                              color: isActive ? const Color(0xFFEEF4FF) : Colors.transparent,
                              borderRadius: BorderRadius.circular(12),
                              child: InkWell(
                                borderRadius: BorderRadius.circular(12),
                                onTap: () => setState(() => _selectedIndex = idx),
                                child: Padding(
                                  padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                                  child: Row(
                                    children: [
                                      Icon(
                                        _navIcons[idx],
                                        size: 20,
                                        color: isActive ? const Color(0xFF2563EB) : const Color(0xFF94A3B8),
                                      ),
                                      const SizedBox(width: 14),
                                      Text(
                                        _navTitles[idx],
                                        style: TextStyle(
                                          fontSize: 14,
                                          fontWeight: isActive ? FontWeight.w700 : FontWeight.w600,
                                          color: isActive ? const Color(0xFF2563EB) : const Color(0xFF94A3B8),
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                              ),
                            );
                          },
                        ),
                      ),
                      // Sidebar Footer
                      Padding(
                        padding: const EdgeInsets.all(20),
                        child: Container(
                          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                          decoration: BoxDecoration(
                            color: const Color(0xFFF1F5F9),
                            borderRadius: BorderRadius.circular(8),
                          ),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: const [
                              Icon(Icons.devices_rounded, size: 14, color: Color(0xFF64748B)),
                              SizedBox(width: 6),
                              Text(
                                'Web & Mobile Ready',
                                style: TextStyle(
                                  fontSize: 11,
                                  fontWeight: FontWeight.w600,
                                  color: Color(0xFF64748B),
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
                // Divider
                Container(width: 1, color: const Color(0xFFE2E8F0)),
                // Main Area
                Expanded(
                  child: Column(
                    children: [
                      // Desktop Top Header
                      Container(
                        height: 70,
                        color: Colors.white,
                        padding: const EdgeInsets.symmetric(horizontal: 32),
                        child: Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            const Text(
                              'MONITORING LOVRA',
                              style: TextStyle(
                                fontSize: 22,
                                fontWeight: FontWeight.w800,
                                color: Color(0xFF1E3A8A),
                                letterSpacing: -0.2,
                              ),
                            ),
                            Row(
                              children: [
                                _HeaderCircularButton(
                                  icon: Icons.settings_outlined,
                                  onPressed: () => setState(() => _selectedIndex = 3),
                                ),
                                const SizedBox(width: 12),
                                Stack(
                                  children: [
                                    _HeaderCircularButton(
                                      icon: Icons.notifications_outlined,
                                      onPressed: () => _showAlertDetailDialog(context),
                                    ),
                                    Positioned(
                                      top: 8,
                                      right: 8,
                                      child: Container(
                                        width: 8,
                                        height: 8,
                                        decoration: const BoxDecoration(
                                          color: Color(0xFFF43F5E),
                                          shape: BoxShape.circle,
                                        ),
                                      ),
                                    ),
                                  ],
                                ),
                                const SizedBox(width: 14),
                                GestureDetector(
                                  onTap: () => setState(() => _selectedIndex = 4),
                                  child: const CircleAvatar(
                                    radius: 20,
                                    backgroundColor: Color(0xFFE2E8F0),
                                    child: Icon(Icons.person, color: Color(0xFF64748B)),
                                  ),
                                ),
                                const SizedBox(width: 12),
                                _HeaderCircularButton(
                                  icon: Icons.logout_rounded,
                                  onPressed: widget.onLogout,
                                ),
                              ],
                            ),
                          ],
                        ),
                      ),
                      Container(height: 1, color: const Color(0xFFE2E8F0)),
                      // View Content
                      Expanded(
                        child: _buildCurrentView(),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          );
        }
      },
    );
  }

  Widget _buildCurrentView() {
    switch (_selectedIndex) {
      case 0:
        return const LovraDashboardView();
      case 1:
        return const MonitoringView();
      case 2:
        return const RiwayatView();
      case 3:
        return const PengaturanView();
      case 4:
        return AkunView(
          userName: widget.userName,
          userEmail: widget.userEmail,
          userRole: widget.userRole,
          onLogout: widget.onLogout,
        );
      default:
        return const LovraDashboardView();
    }
  }

  void _showAlertDetailDialog(BuildContext context) {
    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Peringatan Aktif', style: TextStyle(fontWeight: FontWeight.w700)),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: const [
            Text('• Suhu melebihi batas maksimum · Sistem RAS (32.5 °C)'),
            SizedBox(height: 8),
            Text('• pH berada di bawah batas minimum · Sistem RAS (5.80)'),
            SizedBox(height: 8),
            Text('• TDS melebihi batas maksimum · Sistem RAS (350 ppm)'),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx),
            child: const Text('Tutup'),
          ),
        ],
      ),
    );
  }
}

/// Header Circular Button
class _HeaderCircularButton extends StatelessWidget {
  final IconData icon;
  final VoidCallback onPressed;

  const _HeaderCircularButton({required this.icon, required this.onPressed});

  @override
  Widget build(BuildContext context) {
    return Material(
      color: Colors.white,
      shape: const CircleBorder(side: BorderSide(color: Color(0xFFE2E8F0))),
      child: InkWell(
        customBorder: const CircleBorder(),
        onTap: onPressed,
        child: SizedBox(
          width: 40,
          height: 40,
          child: Icon(icon, size: 20, color: const Color(0xFF64748B)),
        ),
      ),
    );
  }
}

/// Main Dashboard View (Identical to UI Mockup)
class LovraDashboardView extends StatefulWidget {
  const LovraDashboardView({super.key});

  @override
  State<LovraDashboardView> createState() => _LovraDashboardViewState();
}

class _LovraDashboardViewState extends State<LovraDashboardView> {
  String _selectedRack = 'Semua Sensor (Sistem RAS)';
  int _alertPage = 1;

  final List<String> _rackList = [
    'Semua Sensor (Sistem RAS)',
    'Sensor Suhu',
    'Sensor pH',
    'Sensor TDS',
  ];

  final Map<int, String> _alerts = {
    1: 'Suhu melebihi batas maksimum (Sistem RAS)',
    2: 'pH berada di bawah batas minimum (Sistem RAS)',
    3: 'TDS melebihi batas maksimum (Sistem RAS)',
    4: 'Pemantauan rutin Sistem RAS aktif',
  };

  @override
  Widget build(BuildContext context) {
    return LayoutBuilder(
      builder: (context, constraints) {
        final isNarrow = constraints.maxWidth < 900;

        return SingleChildScrollView(
          padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Subheader: Title, Status Badge, Dropdown
              _buildSubheader(isNarrow),
              const SizedBox(height: 20),

              // 3 Metric Cards: Suhu, pH, TDS
              _buildMetricsGrid(isNarrow),
              const SizedBox(height: 24),

              // Bottom Grid: Riwayat (24 Jam) & Alert
              if (isNarrow) ...[
                _buildRiwayatCard(),
                const SizedBox(height: 20),
                _buildAlertCard(),
              ] else ...[
                Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Expanded(flex: 6, child: _buildRiwayatCard()),
                    const SizedBox(width: 24),
                    Expanded(flex: 4, child: _buildAlertCard()),
                  ],
                ),
              ],
              const SizedBox(height: 32),
            ],
          ),
        );
      },
    );
  }

  Widget _buildSubheader(bool isNarrow) {
    final titleWidget = const Text(
      'MONITORING BUDIDAYA LOBSTER\nVERTIKAL RAS',
      style: TextStyle(
        fontSize: 14,
        fontWeight: FontWeight.w800,
        color: Color(0xFF1E293B),
        letterSpacing: 0.2,
      ),
    );

    final controlsWidget = Wrap(
      spacing: 12,
      runSpacing: 8,
      crossAxisAlignment: WrapCrossAlignment.center,
      children: [
        // Status Badge: Online - Terakhir Update : 5 Detik lalu
        Container(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 7),
          decoration: BoxDecoration(
            color: const Color(0xFFDCFCE7),
            borderRadius: BorderRadius.circular(30),
          ),
          child: Row(
            mainAxisSize: MainAxisSize.min,
            children: const [
              Icon(Icons.wifi_rounded, size: 16, color: Color(0xFF16A34A)),
              SizedBox(width: 6),
              Text(
                'Online-Tekahir Update :5 Detik lalu',
                style: TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.w700,
                  color: Color(0xFF15803D),
                ),
              ),
            ],
          ),
        ),

        // Dropdown Selector: RAK A - Tingkat 1
        Container(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 2),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(30),
            border: Border.all(color: const Color(0xFFCBD5E1)),
          ),
          child: DropdownButtonHideUnderline(
            child: DropdownButton<String>(
              value: _selectedRack,
              icon: const Icon(Icons.arrow_drop_down, color: Color(0xFF475569)),
              style: const TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w600,
                color: Color(0xFF1E293B),
              ),
              items: _rackList.map((rack) {
                return DropdownMenuItem<String>(
                  value: rack,
                  child: Text(rack),
                );
              }).toList(),
              onChanged: (val) {
                if (val != null) setState(() => _selectedRack = val);
              },
            ),
          ),
        ),
      ],
    );

    if (isNarrow) {
      return Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          titleWidget,
          const SizedBox(height: 12),
          controlsWidget,
        ],
      );
    } else {
      return Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          titleWidget,
          controlsWidget,
        ],
      );
    }
  }

  Widget _buildMetricsGrid(bool isNarrow) {
    final cards = [
      const MetricGradientCard(
        title: 'Suhu',
        icon: Icons.thermostat_outlined,
        value: '23.8 ° C',
        status: 'Normal',
      ),
      const MetricGradientCard(
        title: 'pH',
        icon: Icons.science_outlined,
        value: '7.4',
        status: 'Normal',
      ),
      const MetricGradientCard(
        title: 'TDS',
        icon: Icons.water_drop_outlined,
        value: '345 ppm',
        status: 'Normal',
      ),
    ];

    if (isNarrow) {
      return Column(
        children: cards.map((c) => Padding(padding: const EdgeInsets.only(bottom: 14), child: c)).toList(),
      );
    } else {
      return Row(
        children: [
          Expanded(child: cards[0]),
          const SizedBox(width: 20),
          Expanded(child: cards[1]),
          const SizedBox(width: 20),
          Expanded(child: cards[2]),
        ],
      );
    }
  }

  Widget _buildRiwayatCard() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        const Text(
          'Riwayat (24 Jam Terakhir)',
          style: TextStyle(
            fontSize: 15,
            fontWeight: FontWeight.w800,
            color: Color(0xFF1E293B),
          ),
        ),
        const SizedBox(height: 12),
        Container(
          height: 220,
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(18),
            border: Border.all(color: const Color(0xFFEDF2F7)),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withOpacity(0.03),
                blurRadius: 10,
                offset: const Offset(0, 4),
              ),
            ],
          ),
          child: CustomPaint(
            size: Size.infinite,
            painter: LovraAreaChartPainter(),
          ),
        ),
      ],
    );
  }

  Widget _buildAlertCard() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: const [
            Text(
              'Alert',
              style: TextStyle(
                fontSize: 15,
                fontWeight: FontWeight.w800,
                color: Color(0xFF1E293B),
              ),
            ),
            SizedBox(width: 6),
            Icon(Icons.notifications_none_rounded, size: 18, color: Color(0xFFF43F5E)),
          ],
        ),
        const SizedBox(height: 12),
        // Alert Box
        Container(
          padding: const EdgeInsets.all(22),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(18),
            border: Border.all(color: const Color(0xFFEDF2F7)),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withOpacity(0.03),
                blurRadius: 10,
                offset: const Offset(0, 4),
              ),
            ],
          ),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Warning Triangle Icon
              Container(
                width: 44,
                height: 44,
                decoration: const BoxDecoration(
                  color: Color(0xFFFEF3C7),
                  shape: BoxShape.circle,
                ),
                child: const Icon(
                  Icons.warning_amber_rounded,
                  color: Color(0xFFD97706),
                  size: 28,
                ),
              ),
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      _alerts[_alertPage] ?? 'Suhu terlalu tinggi! Pada Rak2',
                      style: const TextStyle(
                        fontSize: 15,
                        fontWeight: FontWeight.w700,
                        color: Color(0xFF1E293B),
                        height: 1.3,
                      ),
                    ),
                    const SizedBox(height: 4),
                    const Text(
                      'Segera periksa sirkulasi pendingin bak.',
                      style: TextStyle(
                        fontSize: 12,
                        color: Color(0xFF64748B),
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 12),
        // Pagination: < Previous 1 2 3 4 Next >
        Row(
          mainAxisAlignment: MainAxisAlignment.end,
          children: [
            TextButton(
              onPressed: _alertPage > 1 ? () => setState(() => _alertPage--) : null,
              child: Text(
                '< Previous',
                style: TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.w700,
                  color: _alertPage > 1 ? const Color(0xFF2563EB) : const Color(0xFFCBD5E1),
                ),
              ),
            ),
            ...List.generate(4, (index) {
              final pageNum = index + 1;
              final isActive = _alertPage == pageNum;
              return Padding(
                padding: const EdgeInsets.symmetric(horizontal: 3),
                child: InkWell(
                  onTap: () => setState(() => _alertPage = pageNum),
                  borderRadius: BorderRadius.circular(20),
                  child: Container(
                    width: 28,
                    height: 28,
                    alignment: Alignment.center,
                    decoration: BoxDecoration(
                      color: isActive ? const Color(0xFF2563EB) : Colors.transparent,
                      shape: BoxShape.circle,
                    ),
                    child: Text(
                      '$pageNum',
                      style: TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.w700,
                        color: isActive ? Colors.white : const Color(0xFF475569),
                      ),
                    ),
                  ),
                ),
              );
            }),
            TextButton(
              onPressed: _alertPage < 4 ? () => setState(() => _alertPage++) : null,
              child: Text(
                'Next >',
                style: TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.w700,
                  color: _alertPage < 4 ? const Color(0xFF2563EB) : const Color(0xFFCBD5E1),
                ),
              ),
            ),
          ],
        ),
      ],
    );
  }
}

/// Gradient Metric Card (Suhu, pH, TDS)
class MetricGradientCard extends StatelessWidget {
  final String title;
  final IconData icon;
  final String value;
  final String status;

  const MetricGradientCard({
    super.key,
    required this.title,
    required this.icon,
    required this.value,
    required this.status,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 20),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: [
            Color(0xFF1B35A6),
            Color(0xFF2558E6),
            Color(0xFF3B82F6),
          ],
        ),
        borderRadius: BorderRadius.circular(18),
        boxShadow: [
          BoxShadow(
            color: const Color(0xFF1B35A6).withOpacity(0.35),
            blurRadius: 20,
            offset: const Offset(0, 8),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.center,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                title,
                style: const TextStyle(
                  fontSize: 22,
                  fontWeight: FontWeight.w800,
                  color: Colors.white,
                ),
              ),
              Icon(icon, color: Colors.white, size: 28),
            ],
          ),
          const SizedBox(height: 16),
          Text(
            value,
            style: const TextStyle(
              fontSize: 34,
              fontWeight: FontWeight.w800,
              color: Colors.white,
              letterSpacing: -0.5,
            ),
          ),
          const SizedBox(height: 16),
          // Salmon/Coral Badge: Normal
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 28, vertical: 6),
            decoration: BoxDecoration(
              color: const Color(0xFFF87171),
              borderRadius: BorderRadius.circular(20),
              boxShadow: [
                BoxShadow(
                  color: const Color(0xFFF87171).withOpacity(0.4),
                  blurRadius: 8,
                  offset: const Offset(0, 4),
                ),
              ],
            ),
            child: Text(
              status,
              style: const TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w700,
                color: Colors.white,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

/// Area Chart Custom Painter matching the mockup curve & grid
class LovraAreaChartPainter extends CustomPainter {
  @override
  void paint(Canvas canvas, Size size) {
    const leftPad = 36.0;
    const bottomPad = 24.0;
    const topPad = 12.0;
    const rightPad = 12.0;

    final chartWidth = size.width - leftPad - rightPad;
    final chartHeight = size.height - topPad - bottomPad;

    // Grid Lines & Y Labels (0, 200, 400, 600, 800)
    final yValues = [800, 600, 400, 200, 0];
    final gridPaint = Paint()
      ..color = const Color(0xFFEDF2F7)
      ..strokeWidth = 1.0;

    const labelStyle = TextStyle(
      color: Color(0xFF94A3B8),
      fontSize: 10,
      fontWeight: FontWeight.w600,
    );

    for (int i = 0; i < yValues.length; i++) {
      final y = topPad + (i / (yValues.length - 1)) * chartHeight;
      canvas.drawLine(Offset(leftPad, y), Offset(size.width - rightPad, y), gridPaint);

      final textSpan = TextSpan(text: '${yValues[i]}', style: labelStyle);
      final textPainter = TextPainter(text: textSpan, textDirection: TextDirection.ltr)..layout();
      textPainter.paint(canvas, Offset(leftPad - textPainter.width - 6, y - textPainter.height / 2));
    }

    // X Labels: 19.00, 20.00, 21.00, 22.00, 23.00, 24.00, 01.00
    final xLabels = ['19.00', '20.00', '21.00', '22.00', '23.00', '24.00', '01.00'];
    final dataPoints = [200.0, 350.0, 480.0, 800.0, 240.0, 580.0, 620.0];

    for (int i = 0; i < xLabels.length; i++) {
      final x = leftPad + (i / (xLabels.length - 1)) * chartWidth;
      final textSpan = TextSpan(text: xLabels[i], style: labelStyle);
      final textPainter = TextPainter(text: textSpan, textDirection: TextDirection.ltr)..layout();
      textPainter.paint(canvas, Offset(x - textPainter.width / 2, size.height - textPainter.height));
    }

    // Generate Smooth Curve Path
    final path = Path();
    final fillPath = Path();

    List<Offset> points = [];
    for (int i = 0; i < dataPoints.length; i++) {
      final x = leftPad + (i / (dataPoints.length - 1)) * chartWidth;
      final normY = (dataPoints[i] - 0) / 800;
      final y = topPad + (1 - normY) * chartHeight;
      points.add(Offset(x, y));
    }

    if (points.isNotEmpty) {
      path.moveTo(points[0].dx, points[0].dy);
      fillPath.moveTo(points[0].dx, size.height - bottomPad);
      fillPath.lineTo(points[0].dx, points[0].dy);

      for (int i = 0; i < points.length - 1; i++) {
        final p0 = i > 0 ? points[i - 1] : points[i];
        final p1 = points[i];
        final p2 = points[i + 1];
        final p3 = i < points.length - 2 ? points[i + 2] : p2;

        final cp1 = Offset(p1.dx + (p2.dx - p0.dx) / 6, p1.dy + (p2.dy - p0.dy) / 6);
        final cp2 = Offset(p2.dx - (p3.dx - p1.dx) / 6, p2.dy - (p3.dy - p1.dy) / 6);

        path.cubicTo(cp1.dx, cp1.dy, cp2.dx, cp2.dy, p2.dx, p2.dy);
        fillPath.cubicTo(cp1.dx, cp1.dy, cp2.dx, cp2.dy, p2.dx, p2.dy);
      }

      fillPath.lineTo(points.last.dx, size.height - bottomPad);
      fillPath.close();

      // Fill with blue gradient
      final fillGradient = LinearGradient(
        begin: Alignment.topCenter,
        end: Alignment.bottomCenter,
        colors: [
          const Color(0xFF2563EB).withOpacity(0.25),
          const Color(0xFF3B82F6).withOpacity(0.0),
        ],
      );
      final fillPaint = Paint()
        ..shader = fillGradient.createShader(Rect.fromLTWH(leftPad, topPad, chartWidth, chartHeight));
      canvas.drawPath(fillPath, fillPaint);

      // Stroke Line
      final strokePaint = Paint()
        ..color = const Color(0xFF2563EB)
        ..strokeWidth = 3.0
        ..style = PaintingStyle.stroke
        ..strokeCap = StrokeCap.round
        ..strokeJoin = StrokeJoin.round;
      canvas.drawPath(path, strokePaint);
    }
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}

/// Lobster Logo Widget
class LobsterLogo extends StatelessWidget {
  final double size;
  const LobsterLogo({super.key, this.size = 32});

  @override
  Widget build(BuildContext context) {
    return Container(
      width: size,
      height: size,
      alignment: Alignment.center,
      child: Text(
        '🦞',
        style: TextStyle(fontSize: size * 0.8),
      ),
    );
  }
}

/// Monitoring View
class MonitoringView extends StatelessWidget {
  const MonitoringView({super.key});

  @override
  Widget build(BuildContext context) {
    return ListView(
      padding: const EdgeInsets.all(24),
      children: [
        const Text(
          'Detail Sensor & Aktuator Sistem RAS',
          style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: Color(0xFF1E293B)),
        ),
        const SizedBox(height: 16),
        _buildRackDetailCard('Sensor Aktif', [
          'SEN001 · Sensor Suhu: Normal (28.5 °C)',
          'SEN002 · Sensor pH: Normal (pH 7.20)',
          'SEN003 · Sensor TDS: Peringatan (350 ppm)',
        ]),
        const SizedBox(height: 16),
        _buildRackDetailCard('Aktuator (Valve)', [
          'VALVE-001 · Valve Kontrol Air: OPEN (manual)',
        ]),
      ],
    );
  }

  Widget _buildRackDetailCard(String title, List<String> items) {
    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(title, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: Color(0xFF1E3A8A))),
          const SizedBox(height: 12),
          ...items.map((item) => Padding(
                padding: const EdgeInsets.symmetric(vertical: 4),
                child: Row(
                  children: [
                    const Icon(Icons.check_circle_outline, size: 16, color: Color(0xFF16A34A)),
                    const SizedBox(width: 8),
                    Expanded(child: Text(item, style: const TextStyle(fontSize: 13, color: Color(0xFF334155)))),
                  ],
                ),
              )),
        ],
      ),
    );
  }
}

/// Riwayat View with 1 Minggu / 1 Bulan Chart & Logs
class RiwayatView extends StatefulWidget {
  const RiwayatView({super.key});

  @override
  State<RiwayatView> createState() => _RiwayatViewState();
}

class _RiwayatViewState extends State<RiwayatView> {
  String _selectedRange = '1 Minggu'; // '1 Minggu' or '1 Bulan'
  String _selectedMetric = 'Suhu'; // 'Suhu', 'pH', 'TDS'

  final Map<String, List<String>> _labels = {
    '1 Minggu': ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'],
    '1 Bulan': ['01 Nov', '06 Nov', '11 Nov', '16 Nov', '21 Nov', '26 Nov', '30 Nov'],
  };

  final Map<String, Map<String, List<double>>> _datasets = {
    '1 Minggu': {
      'Suhu': [23.6, 23.9, 24.1, 25.4, 24.0, 23.7, 23.8],
      'pH': [7.3, 7.4, 7.4, 7.2, 7.5, 7.4, 7.4],
      'TDS': [330.0, 342.0, 345.0, 360.0, 348.0, 352.0, 345.0],
    },
    '1 Bulan': {
      'Suhu': [23.4, 23.7, 24.0, 24.6, 24.1, 23.9, 23.8],
      'pH': [7.3, 7.4, 7.3, 7.4, 7.5, 7.4, 7.4],
      'TDS': [325.0, 335.0, 340.0, 355.0, 348.0, 350.0, 345.0],
    },
  };

  final Map<String, Map<String, String>> _stats = {
    '1 Minggu': {
      'Suhu': 'Rata-rata: 24.1 °C | Min: 23.6 °C | Max: 25.4 °C',
      'pH': 'Rata-rata: 7.37 | Min: 7.2 | Max: 7.5',
      'TDS': 'Rata-rata: 346 ppm | Min: 330 | Max: 360 ppm',
    },
    '1 Bulan': {
      'Suhu': 'Rata-rata: 23.9 °C | Min: 23.4 °C | Max: 24.6 °C',
      'pH': 'Rata-rata: 7.39 | Min: 7.3 | Max: 7.5',
      'TDS': 'Rata-rata: 343 ppm | Min: 325 | Max: 355 ppm',
    },
  };

  @override
  Widget build(BuildContext context) {
    final curLabels = _labels[_selectedRange]!;
    final curData = _datasets[_selectedRange]![_selectedMetric]!;
    final statText = _stats[_selectedRange]![_selectedMetric]!;

    final rows = [
      {'time': '20:25:00', 'loc': 'RAK A - Tingkat 1', 's': '23.8 °C', 'p': '7.4', 't': '345 ppm', 'st': 'Normal'},
      {'time': '20:20:00', 'loc': 'RAK A - Tingkat 2', 's': '28.4 °C', 'p': '7.2', 't': '360 ppm', 'st': 'Peringatan'},
      {'time': '20:15:00', 'loc': 'RAK A - Tingkat 1', 's': '23.7 °C', 'p': '7.4', 't': '342 ppm', 'st': 'Normal'},
      {'time': '20:10:00', 'loc': 'RAK B - Tingkat 1', 's': '23.9 °C', 'p': '7.3', 't': '350 ppm', 'st': 'Normal'},
      {'time': '20:05:00', 'loc': 'RAK A - Tingkat 3', 's': '24.0 °C', 'p': '7.4', 't': '338 ppm', 'st': 'Normal'},
    ];

    return ListView(
      padding: const EdgeInsets.all(24),
      children: [
        // Title & Period Tabs
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'Grafik Tren Riwayat',
                  style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: Color(0xFF1E293B)),
                ),
                Text(
                  'Periode $_selectedRange ($_selectedMetric)',
                  style: const TextStyle(fontSize: 12, color: Color(0xFF64748B)),
                ),
              ],
            ),
            // Period Toggle: 1 Minggu | 1 Bulan
            Container(
              decoration: BoxDecoration(
                color: const Color(0xFFF1F5F9),
                borderRadius: BorderRadius.circular(10),
              ),
              padding: const EdgeInsets.all(3),
              child: Row(
                children: ['1 Minggu', '1 Bulan'].map((range) {
                  final active = _selectedRange == range;
                  return GestureDetector(
                    onTap: () => setState(() => _selectedRange = range),
                    child: Container(
                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                      decoration: BoxDecoration(
                        color: active ? Colors.white : Colors.transparent,
                        borderRadius: BorderRadius.circular(8),
                        boxShadow: active
                            ? [BoxShadow(color: Colors.black.withOpacity(0.06), blurRadius: 4, offset: const Offset(0, 1))]
                            : null,
                      ),
                      child: Text(
                        range,
                        style: TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w700,
                          color: active ? const Color(0xFF2563EB) : const Color(0xFF64748B),
                        ),
                      ),
                    ),
                  );
                }).toList(),
              ),
            ),
          ],
        ),
        const SizedBox(height: 14),

        // Metric Selector Buttons (Suhu, pH, TDS)
        Row(
          children: ['Suhu', 'pH', 'TDS'].map((metric) {
            final active = _selectedMetric == metric;
            return Padding(
              padding: const EdgeInsets.only(right: 8),
              child: ChoiceChip(
                label: Text(metric),
                selected: active,
                onSelected: (val) {
                  if (val) setState(() => _selectedMetric = metric);
                },
                selectedColor: const Color(0xFFEEF4FF),
                backgroundColor: Colors.white,
                labelStyle: TextStyle(
                  fontWeight: FontWeight.w700,
                  color: active ? const Color(0xFF2563EB) : const Color(0xFF64748B),
                ),
              ),
            );
          }).toList(),
        ),
        const SizedBox(height: 14),

        // History Chart Card
        Container(
          height: 230,
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(18),
            border: Border.all(color: const Color(0xFFEDF2F7)),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withOpacity(0.03),
                blurRadius: 10,
                offset: const Offset(0, 4),
              ),
            ],
          ),
          child: CustomPaint(
            size: Size.infinite,
            painter: LongTermChartPainter(
              labels: curLabels,
              data: curData,
              metric: _selectedMetric,
            ),
          ),
        ),
        const SizedBox(height: 10),

        // Stats summary bar
        Container(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
          decoration: BoxDecoration(
            color: const Color(0xFFF8FAFC),
            borderRadius: BorderRadius.circular(10),
            border: Border.all(color: const Color(0xFFE2E8F0)),
          ),
          child: Text(
            statText,
            style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: Color(0xFF475569)),
            textAlign: TextAlign.center,
          ),
        ),
        const SizedBox(height: 24),

        // Log Table Header
        const Text('Log Riwayat Pembacaan Lengkap',
            style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: Color(0xFF1E293B))),
        const SizedBox(height: 12),
        ...rows.map((r) => Card(
              margin: const EdgeInsets.only(bottom: 10),
              elevation: 0,
              shape: RoundedRectangleBorder(
                side: const BorderSide(color: Color(0xFFE2E8F0)),
                borderRadius: BorderRadius.circular(12),
              ),
              child: ListTile(
                leading: CircleAvatar(
                  backgroundColor: r['st'] == 'Normal' ? const Color(0xFFDCFCE7) : const Color(0xFFFEF3C7),
                  child: Icon(
                    r['st'] == 'Normal' ? Icons.check : Icons.warning_amber,
                    color: r['st'] == 'Normal' ? const Color(0xFF15803D) : const Color(0xFFD97706),
                    size: 20,
                  ),
                ),
                title: Text('${r['loc']} · ${r['time']}', style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14)),
                subtitle: Text('Suhu: ${r['s']} | pH: ${r['p']} | TDS: ${r['t']}', style: const TextStyle(fontSize: 12)),
                trailing: Text(
                  r['st']!,
                  style: TextStyle(
                    fontWeight: FontWeight.w700,
                    color: r['st'] == 'Normal' ? const Color(0xFF15803D) : const Color(0xFFD97706),
                  ),
                ),
              ),
            )),
      ],
    );
  }
}

/// Long Term Chart Painter for 1 Minggu & 1 Bulan
class LongTermChartPainter extends CustomPainter {
  final List<String> labels;
  final List<double> data;
  final String metric;

  LongTermChartPainter({required this.labels, required this.data, required this.metric});

  @override
  void paint(Canvas canvas, Size size) {
    const leftPad = 38.0;
    const bottomPad = 24.0;
    const topPad = 12.0;
    const rightPad = 16.0;

    final chartWidth = size.width - leftPad - rightPad;
    final chartHeight = size.height - topPad - bottomPad;

    double yMin = 20.0, yMax = 30.0;
    List<double> yTicks = [30.0, 27.5, 25.0, 22.5, 20.0];

    if (metric == 'pH') {
      yMin = 6.0;
      yMax = 9.0;
      yTicks = [9.0, 8.25, 7.5, 6.75, 6.0];
    } else if (metric == 'TDS') {
      yMin = 200.0;
      yMax = 800.0;
      yTicks = [800.0, 650.0, 500.0, 350.0, 200.0];
    }

    final gridPaint = Paint()
      ..color = const Color(0xFFEDF2F7)
      ..strokeWidth = 1.0;

    const labelStyle = TextStyle(
      color: Color(0xFF94A3B8),
      fontSize: 10,
      fontWeight: FontWeight.w600,
    );

    // Y Ticks & Lines
    for (int i = 0; i < yTicks.length; i++) {
      final y = topPad + (i / (yTicks.length - 1)) * chartHeight;
      canvas.drawLine(Offset(leftPad, y), Offset(size.width - rightPad, y), gridPaint);

      final valStr = metric == 'pH' ? yTicks[i].toStringAsFixed(1) : yTicks[i].toInt().toString();
      final textSpan = TextSpan(text: valStr, style: labelStyle);
      final textPainter = TextPainter(text: textSpan, textDirection: TextDirection.ltr)..layout();
      textPainter.paint(canvas, Offset(leftPad - textPainter.width - 6, y - textPainter.height / 2));
    }

    // X Labels
    for (int i = 0; i < labels.length; i++) {
      final x = leftPad + (i / (labels.length - 1)) * chartWidth;
      final textSpan = TextSpan(text: labels[i], style: labelStyle);
      final textPainter = TextPainter(text: textSpan, textDirection: TextDirection.ltr)..layout();
      textPainter.paint(canvas, Offset(x - textPainter.width / 2, size.height - textPainter.height));
    }

    // Curve Path
    final path = Path();
    final fillPath = Path();

    List<Offset> points = [];
    for (int i = 0; i < data.length; i++) {
      final x = leftPad + (i / (data.length - 1)) * chartWidth;
      final normY = (data[i] - yMin) / (yMax - yMin);
      final y = topPad + (1 - normY.clamp(0.0, 1.0)) * chartHeight;
      points.add(Offset(x, y));
    }

    if (points.isNotEmpty) {
      path.moveTo(points[0].dx, points[0].dy);
      fillPath.moveTo(points[0].dx, size.height - bottomPad);
      fillPath.lineTo(points[0].dx, points[0].dy);

      for (int i = 0; i < points.length - 1; i++) {
        final p0 = i > 0 ? points[i - 1] : points[i];
        final p1 = points[i];
        final p2 = points[i + 1];
        final p3 = i < points.length - 2 ? points[i + 2] : p2;

        final cp1 = Offset(p1.dx + (p2.dx - p0.dx) / 6, p1.dy + (p2.dy - p0.dy) / 6);
        final cp2 = Offset(p2.dx - (p3.dx - p1.dx) / 6, p2.dy - (p3.dy - p1.dy) / 6);

        path.cubicTo(cp1.dx, cp1.dy, cp2.dx, cp2.dy, p2.dx, p2.dy);
        fillPath.cubicTo(cp1.dx, cp1.dy, cp2.dx, cp2.dy, p2.dx, p2.dy);
      }

      fillPath.lineTo(points.last.dx, size.height - bottomPad);
      fillPath.close();

      final fillGradient = LinearGradient(
        begin: Alignment.topCenter,
        end: Alignment.bottomCenter,
        colors: [
          const Color(0xFF2563EB).withOpacity(0.28),
          const Color(0xFF3B82F6).withOpacity(0.0),
        ],
      );
      final fillPaint = Paint()
        ..shader = fillGradient.createShader(Rect.fromLTWH(leftPad, topPad, chartWidth, chartHeight));
      canvas.drawPath(fillPath, fillPaint);

      final strokePaint = Paint()
        ..color = const Color(0xFF2563EB)
        ..strokeWidth = 3.0
        ..style = PaintingStyle.stroke
        ..strokeCap = StrokeCap.round
        ..strokeJoin = StrokeJoin.round;
      canvas.drawPath(path, strokePaint);

      // Draw dot on points
      final dotPaint = Paint()..color = const Color(0xFF2563EB);
      final dotWhitePaint = Paint()..color = Colors.white;
      for (final pt in points) {
        canvas.drawCircle(pt, 5.0, dotPaint);
        canvas.drawCircle(pt, 2.5, dotWhitePaint);
      }
    }
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => true;
}

/// Pengaturan View
class PengaturanView extends StatelessWidget {
  const PengaturanView({super.key});

  @override
  Widget build(BuildContext context) {
    return ListView(
      padding: const EdgeInsets.all(24),
      children: [
        const Text('Pengaturan Ambang Batas Parameter',
            style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: Color(0xFF1E293B))),
        const SizedBox(height: 16),
        _buildSettingField('Suhu Min (°C)', '24.0'),
        _buildSettingField('Suhu Max (°C)', '30.0'),
        _buildSettingField('pH Min', '6.5'),
        _buildSettingField('pH Max', '8.5'),
        _buildSettingField('TDS Min (ppm)', '150'),
        _buildSettingField('TDS Max (ppm)', '300'),
        const SizedBox(height: 20),
        ElevatedButton(
          onPressed: () {
            ScaffoldMessenger.of(context).showSnackBar(
              const SnackBar(content: Text('Pengaturan berhasil disimpan!')),
            );
          },
          style: ElevatedButton.styleFrom(
            backgroundColor: const Color(0xFF2563EB),
            foregroundColor: Colors.white,
            padding: const EdgeInsets.symmetric(vertical: 14),
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
          ),
          child: const Text('Simpan Pengaturan', style: TextStyle(fontWeight: FontWeight.w700)),
        ),
      ],
    );
  }

  Widget _buildSettingField(String label, String value) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: TextFormField(
        initialValue: value,
        decoration: InputDecoration(
          labelText: label,
          filled: true,
          fillColor: Colors.white,
          border: OutlineInputBorder(borderRadius: BorderRadius.circular(10), borderSide: const BorderSide(color: Color(0xFFCBD5E1))),
        ),
      ),
    );
  }
}

/// Akun View
class AkunView extends StatelessWidget {
  final String userName;
  final String userEmail;
  final String userRole;
  final VoidCallback onLogout;

  const AkunView({
    super.key,
    required this.userName,
    required this.userEmail,
    required this.userRole,
    required this.onLogout,
  });

  @override
  Widget build(BuildContext context) {
    return ListView(
      padding: const EdgeInsets.all(24),
      children: [
        const Text('Profil Pengelola RAS Lovra',
            style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: Color(0xFF1E293B))),
        const SizedBox(height: 20),
        Center(
          child: Column(
            children: [
              const CircleAvatar(
                radius: 46,
                backgroundColor: Color(0xFFE2E8F0),
                child: Icon(Icons.person, size: 48, color: Color(0xFF64748B)),
              ),
              const SizedBox(height: 12),
              Text(userName, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700)),
              Text('$userEmail · ${userRole.toUpperCase()}',
                  style: const TextStyle(color: Color(0xFF64748B), fontSize: 13)),
              const SizedBox(height: 24),
              ElevatedButton.icon(
                onPressed: onLogout,
                icon: const Icon(Icons.logout_rounded),
                label: const Text('Keluar (Logout)', style: TextStyle(fontWeight: FontWeight.w700)),
                style: ElevatedButton.styleFrom(
                  backgroundColor: const Color(0xFFEF4444),
                  foregroundColor: Colors.white,
                  padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 14),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }
}
