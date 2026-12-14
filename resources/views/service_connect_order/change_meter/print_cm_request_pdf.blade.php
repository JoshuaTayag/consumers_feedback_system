<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
  <link href="https://fonts.cdnfonts.com/css/franklin-gothic" rel="stylesheet">
  <title>TSD Form</title>
  <style>

    @page {
      margin: 12mm 10mm 10mm 10mm;
    }

    header{
      font-family: 'Franklin Gothic', sans-serif;
      position: relative;
    }
    .heading{
      text-align: center;
      margin: 10px;
    }
    .sub-heading{
      text-align: center;
      font-size: 15px;
    }
    hr, .black{
      padding: 0x;
      margin: 0px;
      border: 1px solid black;
    }
    .img-logo{
      position: absolute;
      top: 65px;
      /* left: 20px; */
      height: 80px;
      width: 80px;
    }
    .img-iso{
      position: absolute;
      top: 65px;
      /* right: 10px; */
      height: 80px;
      width: 100px;
    }
    .img-signature{
      height: 70px;
      width: 150px;
      margin-bottom: -15px;
    }
    .text-center{
      text-align: center;
    }
    .text-center, h3, h4{
      text-align: center;
      line-height: 0.3;
    }
    .text-underline{
      text-decoration: underline;
      text-transform: uppercase;
    }
    .text-align {
      text-align: justify;
      text-justify: inter-word;
    }
    .styled-table {
        border-collapse: collapse;
        /* margin: 25px 0; */
        font-size: 0.9em;
        font-family: sans-serif;
        min-width: 400px;
        box-shadow: 0 0 20px rgba(0, 0, 0, 0.15);
        margin-left: auto;
        margin-right: auto;
        padding-top: 20px;
        padding-bottom: 20px;
    }
    .styled-table thead tr {
        text-align: left;
    }
    .styled-table th,
    .styled-table td {
        padding: 4px 5px;
    }

    .container {
            border: 1px solid black;
            padding: 10px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .header-left {
            text-align: left;
            width: 60%;
        }
        .header-left h1 {
            margin: 0;
            font-size: 18px;
        }
        .header-right {
            text-align: right;
            width: 40%;
        }
        .info {
            margin-top: 10px;
            display: flex;
            justify-content: space-between;
        }
        .info div {
            width: 30%;
        }
        .title {
            text-align: center;
            margin: 20px 0;
            font-size: 20px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .new-header {
            width: 100%; /* Make the table full width */
            border-collapse: collapse; /* Remove gaps between cell borders */
        }
        .new-header td, .new-header th {
            border: 1px solid black; /* Add borders to all cells */
            padding: 8px; /* Add padding inside the cells */
            text-align: left; /* Align text to the left */
        }
        thead {
            background-color: #f0f0f0; /* Optional: Light background color for the header */
        }

        #pdf-footer {
          position: fixed;
          bottom: 0;
          left: 0;
          right: 0;
          padding: 6px 15px;
          text-align: right;
          font-size: 12px;
          border-top: 1px solid #000;
          background: #fff;
        }
  </style>
</head>
<body>

    <table class="new-header">
      <tbody>
        <tr>
          <td rowspan="4"><img src="{{ public_path('images/logo.png') }}" alt="" class="img-logo"></td>
          <td colspan="3" style="padding-bottom: 0px !important; border-bottom:none;"><h3>LEYTE V ELECTRIC COOPERATIVE, INC.</h3></td>
          <td rowspan="4"><img src="{{ public_path('images/iso.png') }}" alt="" class="img-iso"></td>
        </tr>

        <tr>
          <td colspan="3" style="text-align: center !important; border:none; padding-top:0px;">
            <span style="font-size: 13px">
              Brgy. San Pablo, Ormoc City, Leyte<br>
              Cellular Phone Nos. Calls Only: Globe: 0917-683-7230<br>
              Website: www.leyeco-v.com.ph    eMail Address: info@leyeco-v.com.ph
            </span>
          </td>
        </tr>
        <tr>
            <td><span style="font-size: 13px">Document No.: ISD-FM-0014</span></td>
            <td><span style="font-size: 13px">Revision No.: </span></td>
            <td><span style="font-size: 13px">Effectivity Date: 10/24/2025</span></td>
        </tr>
        <tr>
          <td colspan="3"><h3>REQUEST FOR CHANGE METER</h3></td>
        </tr>
      </tbody>
    </table>


  <div class="div" style="margin-top: 0px; margin-bottom: 0px; padding-bottom: 0px;">

    <table class="styled-table" style="font-size: 14px; width: 100%; padding-top: 25px; padding-bottom: 0px;">
      <tbody>
        <tr><td>Control No. : {{$changeMeterRequest->control_no}}</td></tr>
        <tr>
          <td>Account #: {{ substr($changeMeterRequest->account_number, 0, 2) }}-{{ substr($changeMeterRequest->account_number, 2, 4) }}-{{ substr($changeMeterRequest->account_number, 6, 4) }}</td>
          <td>Old Meter #: {{$changeMeterRequest->old_meter_no}}</td>
        </tr>
        <tr>
          <td>Name: {{$changeMeterRequest->last_name.', '.$changeMeterRequest->first_name}}</td>
          <td>C/O: {{$changeMeterRequest->care_of}}</td>
        </tr>
        <tr><td>Contact #: {{$changeMeterRequest->contact_no}}</td></tr>
        <tr>
          <td>Address: {{$changeMeterRequest->sitio.', '.$changeMeterRequest->barangay->barangay_name.', '.$changeMeterRequest->municipality->municipality_name}}</td>
          <td>Latitude: {{$changeMeterRequest->latitude}}</td>
        </tr>
        <tr>
          <td>Consumer Type: {{ $changeMeterRequest->consumer_type ?? 'Unknown Type'}}</td>
          <td>Longtitude: {{$changeMeterRequest->longitude}}</td>
        </tr>
        <tr>
          <td>Meter OR #: {{$changeMeterRequest->meter_or_number }}</td>
          <td>Total Amount: PHP {{ number_format($changeMeterRequest->cmr_fees->sum('amount'), 2) }}</td>
        </tr>
        <tr><td>Remarks: {{$changeMeterRequest->remarks}}</td></tr>
        <tr><td>Reference/Landmark: {{$changeMeterRequest->location}}</td></tr>
      </tbody>
    </table>

    <table class="styled-table" style="font-size: 12px; width: 100%; margin-top: 15px; padding-bottom: 0px;">
      <tbody>
        <tr>
          <td class="text-center" style="font-size: 14px;">Received and processed by:</td>
          <td class="text-center" style="font-size: 14px;">Checked by</td>
          <td class="text-center" style="font-size: 14px;">Approved By:</td>
        </tr>
        <tr>
          <td class="text-center"></td>
          <td class="text-center"><img src="images/signatures/bernandino.gif"  alt="" class="img-signature"></td>
          <td class="text-center"><img src="images/signatures/pastor.gif"  alt="" class="img-signature"></td>
        </tr>
        <tr>
          <td class="text-center" style="text-decoration: underline;">E. MAÑACAP / N. PONIENTE</td>
          <td class="text-center" style="text-decoration: underline;">GHANDA R. BERNANDINO</td>
          <td class="text-center" style="text-decoration: underline;">ANA MARIA LOURDES M. PASTOR, MBM</td>
        </tr>
        <tr><td></td></tr>
        <tr>
          <td class="text-center">CWD ANALYST</td>
          <td class="text-center">MSD CHIEF</td>
          <td class="text-center">ISD MANAGER</td>
        </tr>
      </tbody>
    </table>

    <table class="styled-table" style="font-size: 14px; width: 100%; padding-top: 25px; padding-bottom: 0px;">
      <tbody>
        <tr><td>Crew: {{$changeMeterRequest->changeMeterRequestCrew ? $changeMeterRequest->changeMeterRequestCrew->last_name.', '.$changeMeterRequest->changeMeterRequestCrew->first_name : null}}</td></tr>
        <tr>
          <td>Action Taken:</td>
          <td>( ) Acted</td>
          <td>( ) Not Completed</td>
          <td>( ) Rejected</td>
        </tr>
      </tbody>
    </table>
    <table class="styled-table" style="font-size: 14px; width: 100%; padding-top: 0px; padding-bottom: 10px;">
      <tbody>
        <tr><td>Remarks: {{$changeMeterRequest->Remarks}}</td></tr>
        <tr><td>Last Reading: {{$changeMeterRequest->LastRdg}}</td></tr>
        <tr>
          <td>New Meter #: {{$changeMeterRequest->new_meter_no}}</td>
          <td>LEYECO V Seal #: {{$changeMeterRequest->SealNo}}</td>
          <td>ERC Seal #: {{$changeMeterRequest->{'ERC Seal#'} }}</td>
        </tr>
        <tr>
          <td>Date Installed: {{$changeMeterRequest->{'Date Installed'} ? date('F d, Y', strtotime($changeMeterRequest->{'Date Installed'})) : ''}}</td>
          <td>Time: {{$changeMeterRequest->KvaType}}</td>
        </tr>
        <tr><td>Kwh meter damage/cause: {{$changeMeterRequest->Ownership }}</td></tr>
      </tbody>
    </table>
    <hr class="black">
    <table class="styled-table" style="font-size: 14px; width: 100%; padding-top: 10px; padding-bottom: 0px;">
      <tbody>
        <tr><td>I acknowledge having received the above service.</td></tr>
        <tr><td>SIGNATURE OVER PRINTED NAME: ___________________________</td></tr>
        <tr><td>Relationship Account Holder: _______________________________</td></tr>
      </tbody>
    </table>
  </div>
  <div id="pdf-footer">
    Date and Time Generated: {{ date('m/d/Y h:i a') }}
  </div>
</body>
</html>