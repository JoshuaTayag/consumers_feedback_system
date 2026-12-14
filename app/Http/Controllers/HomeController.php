<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use DB;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
  /**
   * Create a new controller instance.
   *
   * @return void
   */
  public function __construct()
  {
    $this->middleware(['auth']);
  }

  /**
   * Show the application dashboard.
   *
   * @return \Illuminate\Contracts\Support\Renderable
   */
  public function index()
  {
    if (Auth::user()->hasRole('Consumer')) {
      return view('consumer.dashboard');
    } else {
      $pending_liquidation_count_custodian = DB::table('material_requisition_forms')->where('status', 3)->count();
      $pending_liquidation_count_iad = DB::table('material_requisition_forms')->where('status', 10)->count();
      return view('home')->with(compact('pending_liquidation_count_custodian', 'pending_liquidation_count_iad'));
    }
  }
}
