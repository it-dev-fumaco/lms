<?php

declare(strict_types=1);

namespace App\Models\ShippingDocument;

enum ShippingDocumentType: string
{
    case NormalAirWaybill = 'NORMAL_AIR_WAYBILL';

    case ThermalAirWaybill = 'THERMAL_AIR_WAYBILL';

    case NormalJobAirWaybill = 'NORMAL_JOB_AIR_WAYBILL';

    case ThermalJobAirWaybill = 'THERMAL_JOB_AIR_WAYBILL';

    case ThermalUnpackagedLabel = 'THERMAL_UNPACKAGED_LABEL';
}
