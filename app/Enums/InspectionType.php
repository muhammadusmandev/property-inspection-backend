<?php

namespace App\Enums;

enum InspectionType: string
{
    case INSPECTION = 'inspection';
    case CHECK_IN = 'check-in';
    case INVENTORY = 'inventory';
    case RE_INSPECTION = 're-inspection';
    case CHECK_OUT = 'check-out';
    case PROPERTY_DAMAGE_REPORT = 'property-damage-report';
    case PROPERTY_SHOWING_REPORT = 'property-showing-report';
    case COMMERCIAL_PROPERTY_INSPECTION = 'commercial-property-inspection';
    case PRE_PURCHASE_INSPECTION = 'pre-purchase-inspection';
    case PRE_LISTING_INSPECTION = 'pre-listing-inspection';
    case FINAL_WALKTHROUGH = 'final-walkthrough';
    case BUYER_WALKTHROUGH = 'buyer-walkthrough';
    case LISTING_CONDITION_REPORT = 'listing-condition-report';
    case NEW_CONSTRUCTION_INSPECTION = 'new-construction-inspection';
    case PRE_DRYWALL_INSPECTION = 'pre-drywall-inspection';
    case PHASE_INSPECTION = 'phase-inspection';
    case WARRANTY_11_MONTH_INSPECTION = '11-month-warranty-inspection';
    case ROOF_INSPECTION = 'roof-inspection';
    case FOUNDATION_INSPECTION = 'foundation-inspection';
    case TERMITE_WDO_INSPECTION = 'termite-wdo-inspection';
    case SEWER_SCOPE_INSPECTION = 'sewer-scope-inspection';
    case RADON_TESTING = 'radon-testing';
    case MOLD_INSPECTION = 'mold-inspection';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}