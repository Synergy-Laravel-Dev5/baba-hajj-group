<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Booking;
use App\Models\ExpenseTransaction;
use App\Models\Client;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{

    public function welcome()
    {
        $hajjCount   = Booking::where('package_type', 'hajj')->count();
        $umrahCount  = Booking::where('package_type', 'umrah')->count();

        $hajjRevenue  = Booking::where('package_type', 'hajj')->sum('total_amount');
        $umrahRevenue = Booking::where('package_type', 'umrah')->sum('total_amount');

        return view('welcome', compact('hajjCount', 'umrahCount', 'hajjRevenue', 'umrahRevenue'));
    }


    public function index(Request $request)
    {
        $package = 'hajj';

        $activeHajjYear = (int) (function_exists('active_hajj_year') ? active_hajj_year() : \App\Models\HajjSeason::getActiveYear());
        $seasonYears = \App\Models\HajjSeason::where('is_active', true)
            ->where('year', '!=', '2026')
            ->pluck('year')
            ->map(fn($y) => (int)$y)
            ->toArray();

        if (!empty($seasonYears)) {
            $availableYears = $seasonYears;
        } else {
            $availableYears = [$activeHajjYear];
        }

        // Strictly eliminate 2026 from available years
        $availableYears = array_values(array_filter($availableYears, fn($y) => (int)$y !== 2026));
        if (empty($availableYears)) {
            $availableYears = [2027];
        }

        $sessionYear = session('dashboard_year');
        if ($sessionYear && (int)$sessionYear === 2026) {
            $sessionYear = $activeHajjYear;
        }

        $year = (int) $request->get('year', $sessionYear ?: $activeHajjYear);
        if ($year === 2026 || !in_array($year, $availableYears)) {
            $year = $availableYears[0] ?? $activeHajjYear;
        }

        session(['dashboard_package' => 'hajj']);
        session(['dashboard_year'    => $year]);

        $now           = Carbon::now();
        $weekAgo       = Carbon::now()->subDays(7);
        $lastWeekStart = Carbon::now()->subDays(14);
        $lastWeekEnd   = Carbon::now()->subDays(7);

        $totalUsers = User::count();

        $usersThisWeek = User::where('created_at', '>=', $weekAgo)->count();

        $usersLastWeek = User::whereBetween('created_at', [
            $lastWeekStart,
            $lastWeekEnd
        ])->count();

        $usersTrend = $usersLastWeek > 0
            ? round((($usersThisWeek - $usersLastWeek) / $usersLastWeek) * 100, 1)
            : 0;

        $totalClients = Client::count();
        $clientsThisWeek = Client::where('created_at', '>=', $weekAgo)->count();
        $clientsLastWeek = Client::whereBetween('created_at', [
            $lastWeekStart,
            $lastWeekEnd
        ])->count();
        $clientsTrend = $clientsLastWeek > 0
            ? round((($clientsThisWeek - $clientsLastWeek) / $clientsLastWeek) * 100, 1)
            : 0;

        $baseQuery = fn() => Booking::where('package_type', $package)
            ->where('package_year', $year);

        $totalBookings = $baseQuery()->count();
        $totalPax = \App\Models\BookingPerson::whereHas('booking', function ($q) use ($package, $year) {
            $q->where('package_type', $package)
                ->where('package_year', $year);
        })->count();
        if ($totalPax === 0) {
            $totalPax = (int) $baseQuery()->sum('no_of_pax');
        }

        $onTicketPax = \App\Models\BookingPerson::whereHas('booking', function ($q) use ($package, $year) {
            $q->where('package_type', $package)
                ->where('package_year', $year);
        })->where(function ($q) {
            $q->where('ticket_status', 'on_ticket')
                ->orWhereNull('ticket_status');
        })->count();

        $withoutTicketPax = \App\Models\BookingPerson::whereHas('booking', function ($q) use ($package, $year) {
            $q->where('package_type', $package)
                ->where('package_year', $year);
        })->where('ticket_status', 'without_ticket')->count();

        $paxThisWeek = \App\Models\BookingPerson::whereHas('booking', function ($q) use ($package, $year) {
            $q->where('package_type', $package)
                ->where('package_year', $year);
        })->where('created_at', '>=', $weekAgo)->count();

        $paxLastWeek = \App\Models\BookingPerson::whereHas('booking', function ($q) use ($package, $year) {
            $q->where('package_type', $package)
                ->where('package_year', $year);
        })->whereBetween('created_at', [$lastWeekStart, $lastWeekEnd])->count();

        $paxTrend = $paxLastWeek > 0
            ? round((($paxThisWeek - $paxLastWeek) / $paxLastWeek) * 100, 1)
            : 0;

        $bookingsThisWeek = $baseQuery()
            ->where('created_at', '>=', $weekAgo)
            ->count();

        $bookingsLastWeek = $baseQuery()
            ->whereBetween('created_at', [$lastWeekStart, $lastWeekEnd])
            ->count();

        $bookingsTrend = $bookingsLastWeek > 0
            ? round((($bookingsThisWeek - $bookingsLastWeek) / $bookingsLastWeek) * 100, 1)
            : 0;

        $totalRevenue = $baseQuery()->sum('total_amount');

        $revenueThisWeek = $baseQuery()
            ->where('created_at', '>=', $weekAgo)
            ->sum('total_amount');

        $revenueLastWeek = $baseQuery()
            ->whereBetween('created_at', [$lastWeekStart, $lastWeekEnd])
            ->sum('total_amount');

        $revenueTrend = $revenueLastWeek > 0
            ? round((($revenueThisWeek - $revenueLastWeek) / $revenueLastWeek) * 100, 1)
            : 0;

        $expQuery = fn() => ExpenseTransaction::where('hajj_umrah', $package)
            ->where('year', $year);

        $totalExpensesPkr = $expQuery()->where('currency', 'PKR')->sum('amount');

        $totalExpensesSar = $expQuery()->where('currency', 'SAR')->sum('amount');

        $totalExpensesSarInPkr = $expQuery()->where('currency', 'SAR')
            ->selectRaw('SUM(amount * exchange_rate) as total')
            ->value('total') ?? 0;

        $totalExpenses = $totalExpensesPkr + $totalExpensesSarInPkr;

        $expensesThisWeek = $expQuery()
            ->where('date', '>=', $weekAgo->toDateString())
            ->sum('amount');

        $expensesLastWeek = $expQuery()
            ->whereBetween('date', [
                $lastWeekStart->toDateString(),
                $lastWeekEnd->toDateString()
            ])
            ->sum('amount');

        $expensesTrend = $expensesLastWeek > 0
            ? round((($expensesThisWeek - $expensesLastWeek) / $expensesLastWeek) * 100, 1)
            : 0;

        
        $recentBookings = $baseQuery()
            ->with(['client', 'company'])
            ->latest()
            ->take(6)
            ->get();

        $monthlyData = $this->monthlyBookings($year, $package);

        $flightsThisMonth = $baseQuery()
            ->whereMonth('created_at', $now->month)
            ->where('flight_charges', '>', 0)
            ->count();

        $hotelsThisMonth = $baseQuery()
            ->whereMonth('created_at', $now->month)
            ->whereHas('hotels')
            ->count();

        $visasApproved = $baseQuery()
            ->where('visa_charges', '>', 0)
            ->count();

        $transactionsReceived = \App\Models\Transaction::whereHas('booking', function ($q) use ($package, $year) {
            $q->where('package_type', $package)
                ->where('package_year', $year);
        })
            ->where('status', 'confirmed')
            ->sum('amount');

        $bookingDirectReceived = $baseQuery()->sum('total_received');

        $totalReceived = $transactionsReceived + $bookingDirectReceived;

        $profit   = $totalRevenue - $totalExpenses;
        $isProfit = $profit >= 0;

        $receivedThisWeek = \App\Models\Transaction::where('status', 'confirmed')
            ->whereHas('booking', function ($q) use ($package, $year) {
                $q->where('package_type', $package)
                    ->where('package_year', $year);
            })
            ->where('payment_date', '>=', $weekAgo->toDateString())
            ->sum('amount');

        $receivedLastWeek = \App\Models\Transaction::where('status', 'confirmed')
            ->whereHas('booking', function ($q) use ($package, $year) {
                $q->where('package_type', $package)
                    ->where('package_year', $year);
            })
            ->whereBetween('payment_date', [
                $lastWeekStart->toDateString(),
                $lastWeekEnd->toDateString()
            ])
            ->sum('amount');

        $receivedTrend = $receivedLastWeek > 0
            ? round((($receivedThisWeek - $receivedLastWeek) / $receivedLastWeek) * 100, 1)
            : 0;

        return view('dashboard', compact(
            'package',
            'year',
            'availableYears',

            'totalUsers',
            'usersTrend',

            'totalClients',
            'clientsTrend',

            'onTicketPax',
            'withoutTicketPax',
            'paxTrend',

            'totalExpenses',
            'expensesTrend',
            'totalExpensesPkr',
            'totalExpensesSar',
            'totalExpensesSarInPkr',

            'totalBookings',
            'totalPax',
            'bookingsTrend',

            'totalRevenue',
            'revenueTrend',

            'recentBookings',
            'monthlyData',

            'flightsThisMonth',
            'hotelsThisMonth',
            'visasApproved',

            'totalReceived',
            'receivedTrend',

            'profit',
            'isProfit',
        ));
    }

    private function monthlyBookings(int $year, string $packageType): array
    {
        $rows = Booking::selectRaw('MONTH(created_at) as month, COUNT(*) as total')
            ->where('package_year', $year)
            ->where('package_type', $packageType)
            ->groupBy('month')
            ->pluck('total', 'month');

        return collect(range(1, 12))
            ->map(fn($m) => $rows[$m] ?? 0)
            ->values()
            ->toArray();
    }
}
