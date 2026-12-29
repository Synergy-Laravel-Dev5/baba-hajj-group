<?php

namespace App\Http\Controllers;

use App\Models\Airline;
use App\Models\Booking;
use App\Models\BookingPerson;
use App\Models\Package;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class FlightReportController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request)
    {
        $this->authorize('flight_report_view');
        $data = $this->getFilteredFlightData($request);

        return view('reports.flight', $data);
    }

    public function exportPdf(Request $request)
    {
        $this->authorize('flight_report_export');
        $data = $this->getFilteredFlightData($request);

        $visibleCols = null;
        if ($request->has('columns')) {
            $raw = trim($request->get('columns'));
            if ($raw === 'none' || $raw === '') {
                $visibleCols = [];
            } else {
                $visibleCols = array_values(array_filter(array_map('trim', explode(',', $raw)), fn($v) => $v !== ''));
            }
        }
        $data['visibleColumns'] = $visibleCols;

        $pdf = Pdf::loadView('reports.flight_pdf', $data);
        $pdf->setPaper('A4', 'landscape');
        $pdf->setOption('isHtml5ParserEnabled', true);
        $pdf->setOption('isRemoteEnabled', true);

        $airlinePart = (!empty($data['airline']) && $data['airline'] !== 'all') ? '_' . strtoupper(str_replace(' ', '_', $data['airline'])) : '';
        $typePart    = (!empty($data['flightType']) && $data['flightType'] !== 'all') ? '_' . strtoupper($data['flightType']) : '';
        $ticketPart  = (!empty($data['ticketStatus']) && $data['ticketStatus'] !== 'all') ? '_' . strtoupper($data['ticketStatus']) : '';
        $fileName    = 'Official_Booking_Flight_Schedule' . $airlinePart . $typePart . $ticketPart . '_' . date('Ymd_His') . '.pdf';

        return $pdf->download($fileName);
    }

    public function exportExcel(Request $request)
    {
        $this->authorize('flight_report_export');
        @set_time_limit(180);
        @ini_set('memory_limit', '512M');

        $data     = $this->getFilteredFlightData($request);
        $bookings = $data['bookings'];

        $airlinePart = (!empty($data['airline']) && $data['airline'] !== 'all') ? '_' . strtoupper(str_replace(' ', '_', $data['airline'])) : '';
        $typePart    = (!empty($data['flightType']) && $data['flightType'] !== 'all') ? '_' . strtoupper($data['flightType']) : '';
        $ticketPart  = (!empty($data['ticketStatus']) && $data['ticketStatus'] !== 'all') ? '_' . strtoupper($data['ticketStatus']) : '';
        $fileName    = 'Official_Booking_Flight_Schedule' . $airlinePart . $typePart . $ticketPart . '_' . date('Ymd_His') . '.xlsx';
        $filterSummary = 'Generated: ' . date('d M Y, h:i A') . ' | Airline: ' . strtoupper($data['airline'] ?: 'ALL') . ' | Flight Type: ' . strtoupper($data['flightType'] ?: 'ALL') . ' | Ticket: ' . strtoupper($data['ticketStatus'] ?: 'ALL');

        // Check if PhpSpreadsheet is available
        if (!class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class)) {
            $xlsFileName = str_replace('.xlsx', '.xls', $fileName);
            return response()->streamDownload(function () use ($bookings, $filterSummary) {
                echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
                echo '<head><meta charset="UTF-8"><style>table{border-collapse:collapse;width:100%;} th,td{border:1px solid #000;padding:6px;font-family:Arial,sans-serif;font-size:11px;} th{background-color:#0f172a;color:#fff;font-weight:bold;text-align:center;} .text-center{text-align:center;} .fw-bold{font-weight:bold;}</style></head><body>';
                echo '<h2>PIRWANI HAJJ GROUP - BOOKING FLIGHT REPORT & SCHEDULE</h2>';
                echo '<p>' . htmlspecialchars($filterSummary) . '</p>';
                echo '<table><thead><tr>';
                echo '<th>SR</th><th>HAJJ ID</th><th>HB #</th><th>PASSENGER FULL NAME</th><th>GIVEN NAME</th><th>SURNAME</th><th>HUSBAND / FATHER NAME</th><th>GENDER</th><th>PASSPORT NO</th><th>DOI</th><th>EXPIRY</th><th>VOUCHER #</th><th>BOOKING #</th><th>DEP AIRLINE</th><th>DEP FLIGHT</th><th>DEP SECTOR</th><th>DEP DATE</th><th>DEP PNR</th><th>RET AIRLINE</th><th>RET FLIGHT</th><th>RET SECTOR</th><th>RET DATE</th><th>RET PNR</th><th>PACKAGE</th><th>MAKTAB</th><th>FLIGHT CHARGES</th><th>STATUS</th>';
                echo '</tr></thead><tbody>';

                $sr = 1;
                foreach ($bookings as $b) {
                    $persons = $b->persons;
                    if ($persons->isEmpty()) {
                        $persons = collect([(object)[
                            'full_name' => $b->client?->name ?? 'Passenger',
                            'given_name' => '', 'surname' => '', 'father_name' => '',
                            'hajj_id' => '', 'hb_number' => '', 'gender' => '',
                            'passport_number' => $b->passport_number ?? '',
                            'date_of_issue' => '', 'passport_expiry_date' => '',
                        ]]);
                    }

                    $depDate = $b->departure_date ? date('d/m/Y', strtotime($b->departure_date)) : '—';
                    $arrDate = $b->arrival_date ? date('d/m/Y', strtotime($b->arrival_date)) : '—';
                    $maktabStr = $b->camp ?? ($b->package?->camp_category ? 'Maktab ' . $b->package->camp_category : '—');

                    foreach ($persons as $p) {
                        $pDepAirline = $p->departure_airline ?: ($b->departure_airline ?? '—');
                        $pDepFlight  = $p->departure_flight ?: ($b->departure_flight ?? '—');
                        $pDepFrom    = $p->departure_from ?: ($b->departure_from ?? '');
                        $pDepTo      = $p->departure_to ?: ($b->departure_to ?? '');
                        $pDepDate    = !empty($p->departure_date) ? date('d/m/Y', strtotime($p->departure_date)) : $depDate;
                        $pDepPnr     = $p->departure_pnr ?: ($b->departure_pnr ?? '—');

                        $pArrAirline = $p->arrival_airline ?: ($b->arrival_airline ?? '—');
                        $pArrFlight  = $p->arrival_flight ?: ($b->arrival_flight ?? '—');
                        $pArrFrom    = $p->arrival_from ?: ($b->arrival_from ?? '');
                        $pArrTo      = $p->arrival_to ?: ($b->arrival_to ?? '');
                        $pArrDate    = !empty($p->arrival_date) ? date('d/m/Y', strtotime($p->arrival_date)) : $arrDate;
                        $pArrPnr     = $p->arrival_pnr ?: ($b->arrival_pnr ?? '—');

                        echo '<tr>';
                        echo '<td class="text-center">' . $sr++ . '</td>';
                        echo '<td class="text-center">' . htmlspecialchars($p->hajj_id ?? '') . '</td>';
                        echo '<td class="text-center">' . htmlspecialchars($p->hb_number ?? '') . '</td>';
                        echo '<td class="fw-bold">' . htmlspecialchars($p->full_name ?? '') . '</td>';
                        echo '<td>' . htmlspecialchars($p->given_name ?? '') . '</td>';
                        echo '<td>' . htmlspecialchars($p->surname ?? '') . '</td>';
                        echo '<td>' . htmlspecialchars($p->father_name ?? ($p->husband_or_father_name ?? '')) . '</td>';
                        echo '<td class="text-center">' . strtoupper($p->gender ?? '') . '</td>';
                        echo '<td class="text-center fw-bold">' . htmlspecialchars($p->passport_number ?? '') . '</td>';
                        echo '<td class="text-center">' . (!empty($p->date_of_issue) ? date('d/m/Y', strtotime($p->date_of_issue)) : '') . '</td>';
                        echo '<td class="text-center">' . (!empty($p->passport_expiry_date) ? date('d/m/Y', strtotime($p->passport_expiry_date)) : '') . '</td>';
                        echo '<td class="text-center fw-bold">' . htmlspecialchars($b->voucher_number ?? '') . '</td>';
                        echo '<td class="text-center">' . htmlspecialchars($b->booking_number ?? $b->id) . '</td>';
                        echo '<td>' . htmlspecialchars($pDepAirline) . '</td>';
                        echo '<td class="text-center fw-bold">' . htmlspecialchars($pDepFlight) . '</td>';
                        echo '<td class="text-center">' . htmlspecialchars($pDepFrom . ($pDepTo ? ' -> ' . $pDepTo : '')) . '</td>';
                        echo '<td class="text-center">' . $pDepDate . '</td>';
                        echo '<td class="text-center fw-bold">' . htmlspecialchars($pDepPnr) . '</td>';
                        echo '<td>' . htmlspecialchars($pArrAirline) . '</td>';
                        echo '<td class="text-center fw-bold">' . htmlspecialchars($pArrFlight) . '</td>';
                        echo '<td class="text-center">' . htmlspecialchars($pArrFrom . ($pArrTo ? ' -> ' . $pArrTo : '')) . '</td>';
                        echo '<td class="text-center">' . $pArrDate . '</td>';
                        echo '<td class="text-center fw-bold">' . htmlspecialchars($pArrPnr) . '</td>';
                        echo '<td>' . htmlspecialchars($b->package->package_title ?? ($b->package->name ?? '')) . '</td>';
                        echo '<td class="text-center">' . htmlspecialchars($maktabStr) . '</td>';
                        echo '<td class="text-center">' . number_format($b->flight_charges ?? 0) . '</td>';
                        echo '<td class="text-center">Scheduled</td>';
                        echo '</tr>';
                    }
                }
                echo '</tbody></table></body></html>';
            }, $xlsFileName, [
                'Content-Type' => 'application/vnd.ms-excel',
                'Content-Disposition' => 'attachment; filename="' . $xlsFileName . '"',
            ]);
        }

        // PhpSpreadsheet Export
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Flight Schedule');

        // Main Title
        $sheet->mergeCells('A1:AA1');
        $sheet->setCellValue('A1', 'PIRWANI HAJJ GROUP - BOOKING FLIGHT REPORT & SCHEDULE');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color(\PhpOffice\PhpSpreadsheet\Style\Color::COLOR_DARKBLUE));
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        // Subtitle
        $sheet->mergeCells('A2:AA2');
        $sheet->setCellValue('A2', $filterSummary);
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(10)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('666666'));
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        $headers = [
            'SR', 'HAJJ ID', 'HB #', 'PASSENGER FULL NAME', 'GIVEN NAME', 'SURNAME', 'HUSBAND / FATHER NAME',
            'GENDER', 'PASSPORT NO', 'DOI', 'EXPIRY', 'VOUCHER #', 'BOOKING #', 'DEP AIRLINE', 'DEP FLIGHT',
            'DEP SECTOR', 'DEP DATE', 'DEP PNR', 'RET AIRLINE', 'RET FLIGHT', 'RET SECTOR', 'RET DATE', 'RET PNR',
            'PACKAGE', 'MAKTAB', 'FLIGHT CHARGES', 'STATUS'
        ];

        $col = 1;
        foreach ($headers as $header) {
            $cell = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col) . '4';
            $sheet->setCellValue($cell, $header);
            $col++;
        }

        $headerRange = 'A4:' . \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers)) . '4';
        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '071527']],
        ]);

        $rowIdx = 5;
        $sr = 1;
        foreach ($bookings as $b) {
            $persons = $b->persons;
            if ($persons->isEmpty()) {
                $persons = collect([(object)[
                    'full_name' => $b->client?->name ?? 'Passenger',
                    'given_name' => '', 'surname' => '', 'father_name' => '',
                    'hajj_id' => '', 'hb_number' => '', 'gender' => '',
                    'passport_number' => $b->passport_number ?? '',
                    'date_of_issue' => '', 'passport_expiry_date' => '',
                ]]);
            }

            $depDate = $b->departure_date ? date('d/m/Y', strtotime($b->departure_date)) : '—';
            $arrDate = $b->arrival_date ? date('d/m/Y', strtotime($b->arrival_date)) : '—';
            $maktabStr = $b->camp ?? ($b->package?->camp_category ? 'Maktab ' . $b->package->camp_category : '—');

            foreach ($persons as $p) {
                $pDepAirline = $p->departure_airline ?: ($b->departure_airline ?? '—');
                $pDepFlight  = $p->departure_flight ?: ($b->departure_flight ?? '—');
                $pDepFrom    = $p->departure_from ?: ($b->departure_from ?? '');
                $pDepTo      = $p->departure_to ?: ($b->departure_to ?? '');
                $pDepDate    = !empty($p->departure_date) ? date('d/m/Y', strtotime($p->departure_date)) : $depDate;
                $pDepPnr     = $p->departure_pnr ?: ($b->departure_pnr ?? '—');

                $pArrAirline = $p->arrival_airline ?: ($b->arrival_airline ?? '—');
                $pArrFlight  = $p->arrival_flight ?: ($b->arrival_flight ?? '—');
                $pArrFrom    = $p->arrival_from ?: ($b->arrival_from ?? '');
                $pArrTo      = $p->arrival_to ?: ($b->arrival_to ?? '');
                $pArrDate    = !empty($p->arrival_date) ? date('d/m/Y', strtotime($p->arrival_date)) : $arrDate;
                $pArrPnr     = $p->arrival_pnr ?: ($b->arrival_pnr ?? '—');

                $sheet->setCellValue('A' . $rowIdx, $sr++);
                $sheet->setCellValue('B' . $rowIdx, $p->hajj_id ?? '');
                $sheet->setCellValue('C' . $rowIdx, $p->hb_number ?? '');
                $sheet->setCellValue('D' . $rowIdx, $p->full_name ?? '');
                $sheet->setCellValue('E' . $rowIdx, $p->given_name ?? '');
                $sheet->setCellValue('F' . $rowIdx, $p->surname ?? '');
                $sheet->setCellValue('G' . $rowIdx, $p->father_name ?? ($p->husband_or_father_name ?? ''));
                $sheet->setCellValue('H' . $rowIdx, strtoupper($p->gender ?? ''));
                $sheet->setCellValue('I' . $rowIdx, $p->passport_number ?? '');
                $sheet->setCellValue('J' . $rowIdx, !empty($p->date_of_issue) ? date('d/m/Y', strtotime($p->date_of_issue)) : '');
                $sheet->setCellValue('K' . $rowIdx, !empty($p->passport_expiry_date) ? date('d/m/Y', strtotime($p->passport_expiry_date)) : '');
                $sheet->setCellValue('L' . $rowIdx, $b->voucher_number ?? '');
                $sheet->setCellValue('M' . $rowIdx, $b->booking_number ?? $b->id);
                $sheet->setCellValue('N' . $rowIdx, $pDepAirline);
                $sheet->setCellValue('O' . $rowIdx, $pDepFlight);
                $sheet->setCellValue('P' . $rowIdx, $pDepFrom . ($pDepTo ? ' -> ' . $pDepTo : ''));
                $sheet->setCellValue('Q' . $rowIdx, $pDepDate);
                $sheet->setCellValue('R' . $rowIdx, $pDepPnr);
                $sheet->setCellValue('S' . $rowIdx, $pArrAirline);
                $sheet->setCellValue('T' . $rowIdx, $pArrFlight);
                $sheet->setCellValue('U' . $rowIdx, $pArrFrom . ($pArrTo ? ' -> ' . $pArrTo : ''));
                $sheet->setCellValue('V' . $rowIdx, $pArrDate);
                $sheet->setCellValue('W' . $rowIdx, $pArrPnr);
                $sheet->setCellValue('X' . $rowIdx, $b->package->package_title ?? ($b->package->name ?? ''));
                $sheet->setCellValue('Y' . $rowIdx, $maktabStr);
                $sheet->setCellValue('Z' . $rowIdx, $b->flight_charges ?? 0);
                $sheet->setCellValue('AA' . $rowIdx, 'Scheduled');

                $rowIdx++;
            }
        }

        $lastRow = $rowIdx - 1;
        if ($lastRow >= 5) {
            $sheet->getStyle('A5:AA' . $lastRow)->applyFromArray([
                'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'DDDDDD']]],
                'alignment' => ['vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
            ]);
            $sheet->getStyle('A5:C' . $lastRow)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('H5:K' . $lastRow)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('L5:M' . $lastRow)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('O5:R' . $lastRow)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('T5:W' . $lastRow)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('Z5:AA' . $lastRow)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        }

        foreach (range(1, count($headers)) as $cIdx) {
            $sheet->getColumnDimension(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($cIdx))->setAutoSize(true);
        }

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);
    }

    private function getFilteredFlightData(Request $request): array
    {
        $search       = $request->get('search');
        $airline      = $request->get('airline', 'all');
        $flightType   = $request->get('flight_type', 'all');
        $fromDate     = $request->get('from_date');
        $toDate       = $request->get('to_date');
        $packageId    = $request->get('package_id');
        $ticketStatus = $request->get('ticket_status', 'all');

        $query = Booking::with(['client', 'company', 'package'])
            ->whereNull('deleted_at')
            ->whereNotIn('status', ['cancelled', 'rejected']);

        if (!empty($ticketStatus) && $ticketStatus !== 'all') {
            if ($ticketStatus === 'without_ticket') {
                $query->whereHas('persons', function ($pq) {
                    $pq->where('ticket_status', 'without_ticket');
                });
                $query->with(['persons' => function ($pq) {
                    $pq->where('ticket_status', 'without_ticket')->orderBy('id', 'asc');
                }]);
            } elseif ($ticketStatus === 'on_ticket') {
                $query->whereHas('persons', function ($pq) {
                    $pq->where(function ($q) {
                        $q->where('ticket_status', 'on_ticket')
                          ->orWhereNull('ticket_status')
                          ->orWhere('ticket_status', '');
                    });
                });
                $query->with(['persons' => function ($pq) {
                    $pq->where(function ($q) {
                        $q->where('ticket_status', 'on_ticket')
                          ->orWhereNull('ticket_status')
                          ->orWhere('ticket_status', '');
                    })->orderBy('id', 'asc');
                }]);
            }
        } else {
            $query->with(['persons' => function ($pq) {
                $pq->orderBy('id', 'asc');
            }]);
        }

        $today = Carbon::today()->format('Y-m-d');

        // Search Filter
        if (!empty($search)) {
            $term = '%' . trim($search) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('voucher_number', 'LIKE', $term)
                  ->orWhere('departure_flight', 'LIKE', $term)
                  ->orWhere('arrival_flight', 'LIKE', $term)
                  ->orWhere('departure_airline', 'LIKE', $term)
                  ->orWhere('arrival_airline', 'LIKE', $term)
                  ->orWhere('departure_pnr', 'LIKE', $term)
                  ->orWhere('arrival_pnr', 'LIKE', $term)
                  ->orWhere('given_name', 'LIKE', $term)
                  ->orWhere('sur_name', 'LIKE', $term)
                  ->orWhere('passport_number', 'LIKE', $term)
                  ->orWhereHas('client', function ($cq) use ($term) {
                      $cq->where('name', 'LIKE', $term)->orWhere('phone', 'LIKE', $term);
                  })
                  ->orWhereHas('company', function ($comQ) use ($term) {
                      $comQ->where('company_name', 'LIKE', $term);
                  })
                  ->orWhereHas('persons', function ($pq) use ($term) {
                      $pq->where('full_name', 'LIKE', $term)
                         ->orWhere('surname', 'LIKE', $term)
                         ->orWhere('given_name', 'LIKE', $term)
                         ->orWhere('father_name', 'LIKE', $term)
                         ->orWhere('passport_number', 'LIKE', $term)
                         ->orWhere('hajj_id', 'LIKE', $term)
                         ->orWhere('hb_number', 'LIKE', $term);
                  });
            });
        }

        // Airline Filter
        if (!empty($airline) && $airline !== 'all') {
            $query->where(function ($q) use ($airline) {
                $q->where('departure_airline', 'LIKE', '%' . $airline . '%')
                  ->orWhere('arrival_airline', 'LIKE', '%' . $airline . '%');
            });
        }

        // Flight Type / Direction Filter
        if ($flightType === 'with_flight') {
            $query->where(function ($q) {
                $q->whereNotNull('departure_flight')->where('departure_flight', '!=', '')
                  ->orWhereNotNull('departure_pnr')->where('departure_pnr', '!=', '')
                  ->orWhereNotNull('arrival_flight')->where('arrival_flight', '!=', '');
            });
        } elseif ($flightType === 'pending') {
            $query->where(function ($q) {
                $q->whereNull('departure_flight')->orWhere('departure_flight', '')
                  ->orWhereNull('departure_pnr')->orWhere('departure_pnr', '');
            });
        } elseif ($flightType === 'upcoming_departure') {
            $query->whereDate('departure_date', '>=', $today);
        } elseif ($flightType === 'upcoming_arrival') {
            $query->whereDate('arrival_date', '>=', $today);
        }

        // Date Range (filters departure or arrival dates)
        if (!empty($fromDate)) {
            $query->where(function ($q) use ($fromDate) {
                $q->whereDate('departure_date', '>=', $fromDate)
                  ->orWhereDate('arrival_date', '>=', $fromDate);
            });
        }
        if (!empty($toDate)) {
            $query->where(function ($q) use ($toDate) {
                $q->whereDate('departure_date', '<=', $toDate)
                  ->orWhereDate('arrival_date', '<=', $toDate);
            });
        }

        // Package Filter (Multi-Select or Single)
        $rawPackageFilter = $request->get('package_id');
        if (is_array($rawPackageFilter)) {
            $packageFilter = array_values(array_filter(array_map('trim', $rawPackageFilter)));
        } elseif (!empty($rawPackageFilter) && $rawPackageFilter !== 'all') {
            $packageFilter = [trim($rawPackageFilter)];
        } else {
            $packageFilter = [];
        }

        if (!empty($packageFilter)) {
            $query->whereIn('package_id', $packageFilter);
        }

        // Order AZ-wise (booking prefix / hb_number natural order), same as Person Report
        $bookings = $query->orderBy('id', 'asc')
                          ->get()
                          ->sortBy(function ($b) {
                              $hb = trim((string) ($b->persons->pluck('hb_number')->filter()->first() ?: $b->booking_prefix));
                              if ($hb !== '' && preg_match('/^([A-Za-z]+)\s*0*(\d+)$/', $hb, $m)) {
                                  return sprintf('0_%s_%06d_%06d', strtoupper($m[1]), (int) $m[2], (int) $b->id);
                              }
                              if ($hb !== '') {
                                  return sprintf('1_%s_%06d', strtoupper($hb), (int) $b->id);
                              }
                              return sprintf('2_%06d', (int) $b->id);
                          })
                          ->values();

        // KPI Calculations
        $totalBookings       = $bookings->count();
        $totalPassengers     = $bookings->sum(function ($b) use ($ticketStatus) {
            if (!empty($ticketStatus) && $ticketStatus !== 'all') {
                return $b->persons->count();
            }
            return $b->no_of_pax ?: ($b->persons->count() ?: 1);
        });
        $departuresScheduled = $bookings->filter(fn($b) => !empty($b->departure_date))->count();
        $returnsScheduled    = $bookings->filter(fn($b) => !empty($b->arrival_date))->count();
        $pnrsIssued          = $bookings->filter(fn($b) => !empty($b->departure_pnr) || !empty($b->arrival_pnr))->count();
        $totalFlightCharges  = $bookings->sum('flight_charges');

        // Dropdown Data
        $packages = Package::latest()->get();
        $registeredAirlines = Airline::orderBy('name')->pluck('name')->toArray();
        $bookingAirlines = Booking::whereNotNull('departure_airline')->where('departure_airline', '!=', '')->pluck('departure_airline')
            ->merge(Booking::whereNotNull('arrival_airline')->where('arrival_airline', '!=', '')->pluck('arrival_airline'))
            ->unique()->toArray();
        $allAirlines = array_values(array_unique(array_filter(array_merge($registeredAirlines, $bookingAirlines))));

        // Active Flight Seat Blocks (PNR Inventory) with live remaining seats
        $seatBlocks = \App\Models\FlightSeatBlock::where('status', 'active')
            ->orderByDesc('id')
            ->get();
        if ($seatBlocks->isNotEmpty()) {
            $blockPnrs = $seatBlocks->flatMap(fn($v) => [strtoupper(trim((string)$v->pnr)), strtoupper(trim((string)$v->return_pnr))])->filter()->unique()->values();
            $assignedPersons = BookingPerson::whereHas('booking', fn($q) => $q->whereNull('deleted_at'))
                ->where(function ($q) use ($blockPnrs) {
                    $q->whereIn('departure_pnr', $blockPnrs->all())
                      ->orWhereIn('arrival_pnr', $blockPnrs->all());
                })
                ->get(['id', 'departure_pnr', 'arrival_pnr']);

            $seatBlocks = $seatBlocks->map(function ($blk) use ($assignedPersons) {
                $pnr = strtoupper(trim((string)$blk->pnr));
                $retPnr = strtoupper(trim((string)$blk->return_pnr));
                $used = $assignedPersons->filter(function ($p) use ($pnr, $retPnr) {
                    $dp = strtoupper(trim((string)$p->departure_pnr));
                    $ap = strtoupper(trim((string)$p->arrival_pnr));
                    return ($pnr !== '' && ($dp === $pnr || $ap === $pnr))
                        || ($retPnr !== '' && ($dp === $retPnr || $ap === $retPnr));
                })->count();
                $blk->assigned_seats = $used;
                $blk->remaining_seats = max(0, (int)$blk->total_seats - $used);
                return $blk;
            });
        }

        return compact(
            'bookings',
            'totalBookings',
            'totalPassengers',
            'departuresScheduled',
            'returnsScheduled',
            'pnrsIssued',
            'totalFlightCharges',
            'packages',
            'allAirlines',
            'seatBlocks',
            'search',
            'airline',
            'flightType',
            'ticketStatus',
            'fromDate',
            'toDate',
            'packageId',
            'packageFilter'
        );
    }

    public function uploadTickets(Request $request, Booking $booking)
    {
        $request->validate([
            'tickets'   => 'nullable|array',
            'tickets.*' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:10240',
        ]);

        $flightPersons = is_array($booking->flight_persons) ? $booking->flight_persons : [];
        $names = $request->input('pax_names', []);
        $files = $request->file('tickets', []);

        $uploadDir = public_path('uploads/tickets');
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        foreach ($files as $idx => $file) {
            if ($file && $file->isValid()) {
                $filename = 'ticket_b' . $booking->id . '_p' . $idx . '_' . time() . '.' . $file->getClientOriginalExtension();
                $file->move($uploadDir, $filename);

                if (!isset($flightPersons[$idx]) || !is_array($flightPersons[$idx])) {
                    $flightPersons[$idx] = [];
                }
                if (!empty($names[$idx])) {
                    $flightPersons[$idx]['name'] = $names[$idx];
                }
                $flightPersons[$idx]['ticket_file'] = 'uploads/tickets/' . $filename;
            }
        }

        $booking->flight_persons = array_values($flightPersons);
        $booking->save();

        return back()->with('success', 'Passenger ticket(s) uploaded successfully.');
    }

    /**
     * Search Hajis/Pilgrims by Passport #, Name, Hajj ID, or HB # for Flight Addition modal.
     */
    public function searchPilgrims(Request $request)
    {
        $this->authorize('flight_report_view');

        $q = trim($request->get('q', ''));
        $onlyUnassigned = $request->boolean('only_unassigned', true);
        $packageId = $request->get('package_id');

        $query = BookingPerson::with(['booking.package', 'booking.client'])
            ->whereHas('booking', function ($bq) {
                $bq->whereNull('deleted_at')
                   ->whereNotIn('status', ['cancelled', 'rejected']);
            });

        if ($onlyUnassigned) {
            $query->where(function ($pq) {
                $pq->whereNull('departure_flight')->orWhere('departure_flight', '');
            })->where(function ($pq) {
                $pq->whereNull('departure_pnr')->orWhere('departure_pnr', '');
            })->where(function ($pq) {
                $pq->whereNull('departure_ticket_file')->orWhere('departure_ticket_file', '');
            });
        }

        if (!empty($packageId) && $packageId !== 'all') {
            $query->whereHas('booking', fn($bq) => $bq->where('package_id', $packageId));
        }

        if ($q !== '') {
            $term = '%' . $q . '%';
            $query->where(function ($pq) use ($term) {
                $pq->where('passport_number', 'LIKE', $term)
                   ->orWhere('full_name', 'LIKE', $term)
                   ->orWhere('given_name', 'LIKE', $term)
                   ->orWhere('surname', 'LIKE', $term)
                   ->orWhere('hajj_id', 'LIKE', $term)
                   ->orWhere('hb_number', 'LIKE', $term)
                   ->orWhereHas('booking', function ($bq) use ($term) {
                       $bq->where('voucher_number', 'LIKE', $term)
                          ->orWhere('id', 'LIKE', $term)
                          ->orWhereHas('client', function ($cq) use ($term) {
                              $cq->where('name', 'LIKE', $term);
                          });
                   });
            });
        }

        $persons = $query->orderBy('id', 'desc')->limit(100)->get();

        return response()->json([
            'success' => true,
            'data' => $persons->map(function ($p) {
                $hasFlight = !empty($p->departure_flight) || !empty($p->departure_pnr) || !empty($p->departure_ticket_file);
                return [
                    'id'              => $p->id,
                    'booking_id'      => $p->booking_id,
                    'full_name'       => $p->full_name,
                    'passport_number' => $p->passport_number ?: '—',
                    'hajj_id'         => $p->hajj_id ?: '—',
                    'hb_number'       => $p->hb_number ?: '—',
                    'gender'          => strtoupper($p->gender ?: '—'),
                    'voucher_number'  => $p->booking?->voucher_number ?: ('#' . $p->booking_id),
                    'package_name'    => $p->booking?->package?->package_title ?? ($p->booking?->package?->name ?? '—'),
                    'has_flight'      => $hasFlight,
                    'current_flight'  => trim(($p->departure_flight ?? '') . ' ' . ($p->departure_pnr ? '(' . $p->departure_pnr . ')' : '')),
                ];
            })->values(),
        ]);
    }

    /**
     * Bulk assign a flight itinerary + Departure/Arrival tickets to multiple selected Hajis.
     */
    public function bulkAssignFlight(Request $request)
    {
        $this->authorize('flight_report_view');

        $request->validate([
            'person_ids'        => 'required|array|min:1',
            'person_ids.*'      => 'integer|exists:booking_persons,id',
            'departure_airline' => 'nullable|string|max:100',
            'departure_flight'  => 'nullable|string|max:50',
            'departure_from'    => 'nullable|string|max:100',
            'departure_to'      => 'nullable|string|max:100',
            'departure_date'    => 'nullable|date',
            'departure_time'    => 'nullable|string|max:30',
            'departure_pnr'     => 'nullable|string|max:50',
            'departure_legs'    => 'nullable|array',
            'arrival_airline'   => 'nullable|string|max:100',
            'arrival_flight'    => 'nullable|string|max:50',
            'arrival_from'      => 'nullable|string|max:100',
            'arrival_to'        => 'nullable|string|max:100',
            'arrival_date'      => 'nullable|date',
            'arrival_time'      => 'nullable|string|max:30',
            'arrival_pnr'       => 'nullable|string|max:50',
            'arrival_legs'      => 'nullable|array',
            'departure_ticket'  => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:10240',
            'arrival_ticket'    => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:10240',
        ]);

        $uploadDir = public_path('uploads/tickets');
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $depTicketPath = null;
        if ($request->hasFile('departure_ticket') && $request->file('departure_ticket')->isValid()) {
            $f = $request->file('departure_ticket');
            $fname = 'dep_bulk_' . time() . '_' . uniqid() . '.' . $f->getClientOriginalExtension();
            $f->move($uploadDir, $fname);
            $depTicketPath = 'uploads/tickets/' . $fname;
        }

        $arrTicketPath = null;
        if ($request->hasFile('arrival_ticket') && $request->file('arrival_ticket')->isValid()) {
            $f = $request->file('arrival_ticket');
            $fname = 'arr_bulk_' . time() . '_' . uniqid() . '.' . $f->getClientOriginalExtension();
            $f->move($uploadDir, $fname);
            $arrTicketPath = 'uploads/tickets/' . $fname;
        }

        $normalizeLegs = function ($rawLegs) {
            $clean = [];
            if (!is_array($rawLegs)) {
                return $clean;
            }
            foreach ($rawLegs as $leg) {
                if (!is_array($leg)) {
                    continue;
                }
                $airline = trim((string)($leg['airline'] ?? ''));
                $flight  = strtoupper(trim((string)($leg['flight'] ?? '')));
                $from    = strtoupper(trim((string)($leg['from'] ?? '')));
                $to      = strtoupper(trim((string)($leg['to'] ?? '')));
                $date    = !empty($leg['date']) ? $leg['date'] : null;
                $depTime = trim((string)($leg['dep_time'] ?? ($leg['time'] ?? '')));
                $arrTime = trim((string)($leg['arr_time'] ?? ''));
                $layover = trim((string)($leg['layover'] ?? ''));
                if ($airline !== '' || $flight !== '' || $from !== '' || $to !== '' || $date !== null) {
                    $clean[] = [
                        'airline'  => $airline ?: null,
                        'flight'   => $flight ?: null,
                        'from'     => $from ?: null,
                        'to'       => $to ?: null,
                        'date'     => $date,
                        'time'     => $depTime ?: null,
                        'dep_time' => $depTime ?: null,
                        'arr_time' => $arrTime ?: null,
                        'layover'  => $layover ?: null,
                    ];
                }
            }
            return $clean;
        };

        $depLegs = $normalizeLegs($request->input('departure_legs', []));
        $arrLegs = $normalizeLegs($request->input('arrival_legs', []));

        $depAirline = trim((string)$request->input('departure_airline')) ?: ($depLegs[0]['airline'] ?? null);
        $depFlight  = strtoupper(trim((string)$request->input('departure_flight'))) ?: ($depLegs[0]['flight'] ?? null);
        $depFrom    = strtoupper(trim((string)$request->input('departure_from'))) ?: ($depLegs[0]['from'] ?? null);
        $depTo      = strtoupper(trim((string)$request->input('departure_to'))) ?: (!empty($depLegs) ? ($depLegs[count($depLegs) - 1]['to'] ?? null) : null);
        $depDate    = $request->input('departure_date') ?: ($depLegs[0]['date'] ?? null);
        $depTime    = trim((string)$request->input('departure_time')) ?: ($depLegs[0]['time'] ?? null);

        if (empty($depLegs) && ($depAirline || $depFlight || $depFrom || $depTo || $depDate)) {
            $depLegs = [[
                'airline' => $depAirline ?: null,
                'flight'  => $depFlight ?: null,
                'from'    => $depFrom ?: null,
                'to'      => $depTo ?: null,
                'date'    => $depDate ?: null,
                'time'    => $depTime ?: null,
                'layover' => null,
            ]];
        } elseif (!empty($depLegs)) {
            $depFrom = $depLegs[0]['from'] ?? $depFrom;
            $depTo   = $depLegs[count($depLegs) - 1]['to'] ?? $depTo;
            if (count($depLegs) > 1) {
                $depFlight = implode(' / ', array_filter(array_column($depLegs, 'flight'))) ?: $depFlight;
            }
        }

        $arrAirline = trim((string)$request->input('arrival_airline')) ?: ($arrLegs[0]['airline'] ?? null);
        $arrFlight  = strtoupper(trim((string)$request->input('arrival_flight'))) ?: ($arrLegs[0]['flight'] ?? null);
        $arrFrom    = strtoupper(trim((string)$request->input('arrival_from'))) ?: ($arrLegs[0]['from'] ?? null);
        $arrTo      = strtoupper(trim((string)$request->input('arrival_to'))) ?: (!empty($arrLegs) ? ($arrLegs[count($arrLegs) - 1]['to'] ?? null) : null);
        $arrDate    = $request->input('arrival_date') ?: ($arrLegs[0]['date'] ?? null);
        $arrTime    = trim((string)$request->input('arrival_time')) ?: ($arrLegs[0]['time'] ?? null);

        if (empty($arrLegs) && ($arrAirline || $arrFlight || $arrFrom || $arrTo || $arrDate)) {
            $arrLegs = [[
                'airline' => $arrAirline ?: null,
                'flight'  => $arrFlight ?: null,
                'from'    => $arrFrom ?: null,
                'to'      => $arrTo ?: null,
                'date'    => $arrDate ?: null,
                'time'    => $arrTime ?: null,
                'layover' => null,
            ]];
        } elseif (!empty($arrLegs)) {
            $arrFrom = $arrLegs[0]['from'] ?? $arrFrom;
            $arrTo   = $arrLegs[count($arrLegs) - 1]['to'] ?? $arrTo;
            if (count($arrLegs) > 1) {
                $arrFlight = implode(' / ', array_filter(array_column($arrLegs, 'flight'))) ?: $arrFlight;
            }
        }

        $updatePayload = [
            'departure_airline' => $depAirline ?: null,
            'departure_flight'  => $depFlight ?: null,
            'departure_from'    => $depFrom ?: null,
            'departure_to'      => $depTo ?: null,
            'departure_date'    => $depDate ?: null,
            'departure_time'    => $depTime ?: null,
            'departure_pnr'     => strtoupper(trim((string)$request->input('departure_pnr'))) ?: null,
            'departure_legs'    => !empty($depLegs) ? json_encode($depLegs) : null,
            'arrival_airline'   => $arrAirline ?: null,
            'arrival_flight'    => $arrFlight ?: null,
            'arrival_from'      => $arrFrom ?: null,
            'arrival_to'        => $arrTo ?: null,
            'arrival_date'      => $arrDate ?: null,
            'arrival_time'      => $arrTime ?: null,
            'arrival_pnr'       => strtoupper(trim((string)$request->input('arrival_pnr'))) ?: null,
            'arrival_legs'      => !empty($arrLegs) ? json_encode($arrLegs) : null,
            'ticket_status'     => 'on_ticket',
        ];

        if ($depTicketPath) {
            $updatePayload['departure_ticket_file'] = $depTicketPath;
        }
        if ($arrTicketPath) {
            $updatePayload['arrival_ticket_file'] = $arrTicketPath;
        }

        $personIds = $request->input('person_ids', []);

        \Illuminate\Support\Facades\DB::transaction(function () use ($personIds, $updatePayload) {
            BookingPerson::whereIn('id', $personIds)->update($updatePayload);

            // Sync parent booking flight fields if empty so booking-level filters & KPIs stay accurate
            $bookingIds = BookingPerson::whereIn('id', $personIds)->pluck('booking_id')->unique()->filter();
            $bookings = Booking::whereIn('id', $bookingIds)->get();
            foreach ($bookings as $b) {
                $changed = false;
                foreach ([
                    'departure_airline', 'departure_flight', 'departure_date', 'departure_time', 'departure_pnr',
                    'arrival_airline', 'arrival_flight', 'arrival_date', 'arrival_time', 'arrival_pnr',
                ] as $col) {
                    if (empty($b->$col) && !empty($updatePayload[$col])) {
                        $val = $updatePayload[$col];
                        if (in_array($col, ['departure_time', 'arrival_time'], true)) {
                            try {
                                $val = Carbon::parse($val)->format('H:i:s');
                            } catch (\Throwable $te) {
                                continue;
                            }
                        }
                        $b->$col = $val;
                        $changed = true;
                    }
                }
                if ($changed) {
                    $b->save();
                }
            }
        });

        return response()->json([
            'success' => true,
            'message' => count($personIds) . ' Haji(s) ko Flight Itinerary & Tickets successfully assign ho gaye hain!',
        ]);
    }

    /**
     * Auto-read flight e-ticket (Image via Groq Vision, PDF via pure-PHP text extraction + Groq Chat).
     */
    public function scanTicket(Request $request)
    {
        $this->authorize('flight_report_view');

        $request->validate([
            'ticket_file' => 'required|file|mimes:pdf,jpg,jpeg,png,webp|max:10240',
        ]);

        $apiKey = config('services.groq.key') ?: env('GROQ_API_KEY') ?: env('groq_api_key');
        if (empty($apiKey)) {
            return response()->json([
                'success' => false,
                'message' => 'GROQ_API_KEY is not configured in .env.',
            ], 422);
        }

        $file = $request->file('ticket_file');
        $ext = strtolower($file->getClientOriginalExtension());
        $isPdf = $ext === 'pdf' || str_contains(strtolower((string)$file->getMimeType()), 'pdf');

        // Cache identical ticket files by SHA-256 hash to prevent duplicate API token usage
        $fileHash = @hash_file('sha256', $file->getRealPath());
        $cacheKey = $fileHash ? ('groq_ticket_scan_' . $fileHash) : null;
        if ($cacheKey && \Illuminate\Support\Facades\Cache::has($cacheKey)) {
            return response()->json([
                'success' => true,
                'source'  => 'cache',
                'cached'  => true,
                'data'    => \Illuminate\Support\Facades\Cache::get($cacheKey),
            ]);
        }

        $prompt = <<<'PROMPT'
Parse airline e-ticket as strict JSON only:
{"pnr":"","legs":[{"airline":"","flight":"","from":"","to":"","date":"","dep_time":"","arr_time":"","layover":""}]}
Rules: pnr uppercase; from/to 3-letter IATA; flight e.g. "9P-600"; date "YYYY-MM-DD"; times 12h AM/PM; list connecting legs chronologically.
PROMPT;

        try {
            // Use lightweight text-only model for PDFs so vision quota (qwen3.8-27b) is reserved for images
            $visionModel = config('services.groq.vision_model', 'qwen/qwen3.8-27b');
            $textModel   = config('services.groq.text_model', 'openai/gpt-oss-20b');
            $model       = $isPdf ? $textModel : $visionModel;

            if ($isPdf) {
                $rawText = $this->extractTextFromPdf($file->getRealPath());
                if (strlen(trim($rawText)) < 20) {
                    return response()->json([
                        'success' => false,
                        'message' => 'This PDF looks scanned (no selectable text). Please upload a screenshot/image (JPG/PNG) of the ticket for Vision OCR.',
                    ], 422);
                }
                $messages = [
                    [
                        'role' => 'user',
                        'content' => $prompt . "\n\nTICKET TEXT:\n" . mb_substr($rawText, 0, 8000),
                    ],
                ];
            } else {
                $mime = $file->getMimeType() ?: 'image/jpeg';
                $b64 = base64_encode(file_get_contents($file->getRealPath()));
                $dataUri = 'data:' . $mime . ';base64,' . $b64;
                $messages = [
                    [
                        'role' => 'user',
                        'content' => [
                            ['type' => 'text', 'text' => $prompt],
                            ['type' => 'image_url', 'image_url' => ['url' => $dataUri]],
                        ],
                    ],
                ];
            }

            $payload = [
                'model'           => $model,
                'messages'        => $messages,
                'temperature'     => 0,
                'max_tokens'      => 500,
                'response_format' => ['type' => 'json_object'],
            ];
            if (!$isPdf) {
                $payload['reasoning_effort'] = 'none';
            }

            $response = \Illuminate\Support\Facades\Http::withToken($apiKey)
                ->timeout(45)
                ->post('https://api.groq.com/openai/v1/chat/completions', $payload);

            if (!$response->successful()) {
                $status = $response->status();
                if ($status === 429) {
                    return response()->json([
                        'success'      => false,
                        'rate_limited' => true,
                        'message'      => 'Groq API rate limit reached. Please wait a moment and try again.',
                    ], 429);
                }
                return response()->json([
                    'success' => false,
                    'message' => 'Ticket OCR API error (' . $status . ').',
                ], 502);
            }

            $content = (string) $response->json('choices.0.message.content', '');
            $content = preg_replace('/^```(?:json)?\s*|\s*```$/im', '', trim($content));
            $parsed = json_decode($content, true);
            if (!is_array($parsed) && preg_match('/\{[\s\S]*\}/', $content, $jm)) {
                $parsed = json_decode($jm[0], true);
            }

            if (!is_array($parsed)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Could not parse ticket details from AI response.',
                ], 422);
            }

            $resultData = [
                'pnr'  => strtoupper(trim((string) ($parsed['pnr'] ?? ''))),
                'legs' => is_array($parsed['legs'] ?? null) ? array_values($parsed['legs']) : [],
            ];
            if ($cacheKey && ($resultData['pnr'] !== '' || !empty($resultData['legs']))) {
                \Illuminate\Support\Facades\Cache::put($cacheKey, $resultData, now()->addDays(7));
            }

            return response()->json([
                'success' => true,
                'source'  => $isPdf ? 'pdf_text_ai' : 'vision_ai',
                'data'    => $resultData,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ticket scan failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Pure-PHP PDF text extractor (no external pdftotext binary required).
     */
    private function extractTextFromPdf(string $path): string
    {
        $content = @file_get_contents($path);
        if (!$content) return '';

        $text = '';
        if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $content, $streams)) {
            foreach ($streams[1] as $raw) {
                $decoded = @gzuncompress($raw);
                if ($decoded === false) {
                    $decoded = @gzinflate($raw);
                }
                if ($decoded === false) {
                    $decoded = $raw;
                }
                if (preg_match_all('/\(([^()]*)\)\s*Tj/s', $decoded, $tj)) {
                    $text .= ' ' . implode(' ', $tj[1]);
                }
                if (preg_match_all('/\[(.*?)\]\s*TJ/s', $decoded, $tjs)) {
                    foreach ($tjs[1] as $arr) {
                        if (preg_match_all('/\(([^()]*)\)/s', $arr, $parts)) {
                            $text .= ' ' . implode('', $parts[1]);
                        }
                    }
                }
                $text .= "\n";
            }
        }

        // Unescape basic PDF escape sequences
        $text = str_replace(['\\(', '\\)', '\\\\'], ['(', ')', '\\'], $text);
        $text = preg_replace('/[^\x20-\x7E\r\n]/', ' ', $text);
        return trim(preg_replace('/[ \t]+/', ' ', $text));
    }
}
