<?php

namespace App\Http\Controllers\MobileOps;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Giveaway;
use App\Models\Package;
use App\Models\TrainingSession;
use Illuminate\Http\Request;

class HajjPackageController extends Controller
{
    public function index(Request $request)
    {
        $search = trim($request->get('search', ''));
        $activeYear = function_exists('active_hajj_year') ? active_hajj_year() : date('Y');
        $selectedYear = $request->get('year', $activeYear);

        $query = Package::where(function ($q) {
            $q->where('package_type', 'hajj')
              ->orWhereNull('package_type')
              ->orWhere('package_type', '');
        });

        if ($selectedYear !== 'all') {
            $query->where(function ($q) use ($selectedYear) {
                $q->where('gregorian_year', $selectedYear)
                  ->orWhere('year', $selectedYear);
            });
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('package_title', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('package_code', 'like', "%{$search}%")
                  ->orWhere('maktab', 'like', "%{$search}%");
            });
        }

        $packages = $query->latest('id')->paginate(15)->withQueryString();

        $trashTotal = Package::onlyTrashed()->where(function ($q) {
            $q->where('package_type', 'hajj')
              ->orWhereNull('package_type')
              ->orWhere('package_type', '');
        })->count();

        $allSeasons = \App\Models\HajjSeason::orderByDesc('year')->get();

        return view('mobile-ops.hajj-packages.index', compact(
            'packages',
            'search',
            'trashTotal',
            'selectedYear',
            'activeYear',
            'allSeasons'
        ));
    }

    public function create()
    {
        $package = new Package();
        $package->package_type = 'hajj';
        $giveaways = Giveaway::all();
        $companies = Company::all();
        $trainingSessions = TrainingSession::all();
        $hotels = \App\Models\Hotel::all();
        $airlines = \App\Models\Airline::all();
        $trains = \App\Models\Train::all();

        $vehicles = \App\Models\Vehicle::where('status', 'active')->orderBy('vehicle_type')->get();
        if ($vehicles->isEmpty()) {
            $vehicles = \App\Models\Vehicle::all();
        }
        $routes = \App\Models\Route::where('status', 'active')->orderBy('start_place')->get();
        if ($routes->isEmpty()) {
            $routes = \App\Models\Route::all();
        }
        $travelRoutes = \App\Models\TravelRoute::where('status', 'active')->orderBy('name')->get();
        if ($travelRoutes->isEmpty()) {
            $travelRoutes = \App\Models\TravelRoute::all();
        }
        $mealPlans = \App\Models\MealPlan::where('status', 'active')->orderBy('name')->get();
        if ($mealPlans->isEmpty()) {
            $mealPlans = \App\Models\MealPlan::all();
        }

        $layout = 'layout.mobile-master';
        $isMobileOps = true;

        return view('package.create', compact(
            'package',
            'giveaways',
            'companies',
            'trainingSessions',
            'hotels',
            'airlines',
            'trains',
            'vehicles',
            'routes',
            'travelRoutes',
            'mealPlans',
            'layout',
            'isMobileOps'
        ));
    }

    public function edit($id)
    {
        $package = Package::with([
            'accommodations',
            'itinerary',
            'terms',
            'maktabAddress',
            'transports',
            'transportFlights',
            'transportTrains',
            'giveaways',
            'trainingSessions',
        ])->findOrFail($id);

        $giveaways = Giveaway::all();
        $companies = Company::all();
        $trainingSessions = TrainingSession::all();
        $hotels = \App\Models\Hotel::all();
        $airlines = \App\Models\Airline::all();
        $trains = \App\Models\Train::all();

        $vehicles = \App\Models\Vehicle::where('status', 'active')->orderBy('vehicle_type')->get();
        if ($vehicles->isEmpty()) {
            $vehicles = \App\Models\Vehicle::all();
        }
        $routes = \App\Models\Route::where('status', 'active')->orderBy('start_place')->get();
        if ($routes->isEmpty()) {
            $routes = \App\Models\Route::all();
        }
        $travelRoutes = \App\Models\TravelRoute::where('status', 'active')->orderBy('name')->get();
        if ($travelRoutes->isEmpty()) {
            $travelRoutes = \App\Models\TravelRoute::all();
        }
        $mealPlans = \App\Models\MealPlan::where('status', 'active')->orderBy('name')->get();
        if ($mealPlans->isEmpty()) {
            $mealPlans = \App\Models\MealPlan::all();
        }

        $layout = 'layout.mobile-master';
        $isMobileOps = true;

        return view('package.edit', compact(
            'package',
            'giveaways',
            'companies',
            'trainingSessions',
            'hotels',
            'airlines',
            'trains',
            'vehicles',
            'routes',
            'travelRoutes',
            'mealPlans',
            'layout',
            'isMobileOps'
        ));
    }

    public function destroy($id)
    {
        Package::findOrFail($id)->delete();

        return redirect()->route('mobile-ops.hajj-packages.index')
            ->with('success', 'Hajj Package moved to trash.');
    }

    public function trash()
    {
        $packages = Package::onlyTrashed()->where(function ($q) {
            $q->where('package_type', 'hajj')
              ->orWhereNull('package_type')
              ->orWhere('package_type', '');
        })->latest('id')->paginate(15);

        return view('mobile-ops.hajj-packages.trash', compact('packages'));
    }

    public function restore($id)
    {
        Package::onlyTrashed()->findOrFail($id)->restore();

        return redirect()->route('mobile-ops.hajj-packages.index')
            ->with('success', 'Hajj Package restored successfully.');
    }
}
