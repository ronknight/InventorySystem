<?php
/**
 * Printable invoice (CI3 built this HTML as a string in Orders::printDiv()).
 * Standalone page, no layout. Expects: $order, $items (each with product_name), $company.
 */
$orderDate  = date('d/m/Y', (int) $order['date_time']);
$paidStatus = ((int) $order['paid_status'] === 1) ? 'Paid' : 'Unpaid';
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Invoice <?= esc($order['bill_no']) ?></title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="<?= base_url('assets/bower_components/bootstrap/dist/css/bootstrap.min.css') ?>">
  <link rel="stylesheet" href="<?= base_url('assets/bower_components/font-awesome/css/font-awesome.min.css') ?>">
  <link rel="stylesheet" href="<?= base_url('assets/dist/css/AdminLTE.min.css') ?>">
</head>
<body onload="window.print();">

<div class="wrapper">
  <section class="invoice">
    <!-- title row -->
    <div class="row">
      <div class="col-xs-12">
        <h2 class="page-header">
          <?= esc($company['company_name'] ?? '') ?>
          <small class="pull-right">Date: <?= esc($orderDate) ?></small>
        </h2>
      </div>
    </div>

    <!-- info row -->
    <div class="row invoice-info">
      <div class="col-sm-4 invoice-col">
        <b>Bill ID:</b> <?= esc($order['bill_no']) ?><br>
        <b>Name:</b> <?= esc($order['customer_name']) ?><br>
        <b>Address:</b> <?= esc($order['customer_address']) ?><br>
        <b>Phone:</b> <?= esc($order['customer_phone']) ?>
      </div>
    </div>

    <!-- lines -->
    <div class="row">
      <div class="col-xs-12 table-responsive">
        <table class="table table-striped">
          <thead>
          <tr>
            <th>Product name</th>
            <th>Price</th>
            <th>Qty</th>
            <th>Amount</th>
          </tr>
          </thead>
          <tbody>
          <?php foreach ($items as $item): ?>
            <tr>
              <td><?= esc($item['product_name']) ?></td>
              <td><?= esc($item['rate']) ?></td>
              <td><?= esc($item['qty']) ?></td>
              <td><?= esc($item['amount']) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- totals -->
    <div class="row">
      <div class="col-xs-6 pull pull-right">
        <div class="table-responsive">
          <table class="table">
            <tr>
              <th style="width:50%">Gross Amount:</th>
              <td><?= esc($order['gross_amount']) ?></td>
            </tr>
            <?php if ((float) $order['service_charge'] > 0): ?>
              <tr>
                <th>Service Charge (<?= esc($order['service_charge_rate']) ?>%)</th>
                <td><?= esc($order['service_charge']) ?></td>
              </tr>
            <?php endif; ?>
            <?php if ((float) $order['vat_charge'] > 0): ?>
              <tr>
                <th>Vat Charge (<?= esc($order['vat_charge_rate']) ?>%)</th>
                <td><?= esc($order['vat_charge']) ?></td>
              </tr>
            <?php endif; ?>
            <tr>
              <th>Discount:</th>
              <td><?= esc($order['discount']) ?></td>
            </tr>
            <tr>
              <th>Net Amount:</th>
              <td><?= esc($order['net_amount']) ?></td>
            </tr>
            <tr>
              <th>Paid Status:</th>
              <td><?= esc($paidStatus) ?></td>
            </tr>
          </table>
        </div>
      </div>
    </div>
  </section>
</div>
</body>
</html>
