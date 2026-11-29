<?php

namespace Omnistate\Model;

/** How a company returns VAT. */
enum VatRegime: string
{
    /** No VAT return: outside VAT, exempt, or under a small-business franchise (France: franchise en base). */
    case NONE = 'none';
    /** One annual return and instalments (France: régime simplifié, CA12 - abolished on 1 January 2027). */
    case SIMPLIFIED = 'simplified';
    /** A return every month (France: régime réel normal, CA3 monthly). */
    case NORMAL_MONTHLY = 'normal_monthly';
    /** A return every quarter (France: régime réel normal, CA3 quarterly). */
    case NORMAL_QUARTERLY = 'normal_quarterly';
}
