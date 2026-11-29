<?php

namespace Omnistate\Model;

/** How a company's profits are taxed: in its partners' hands (France: IR), or as its own (France: IS). */
enum TaxRegime: string
{
    /** The partners pay income tax on their share (France: impôt sur le revenu, IR). */
    case INCOME_TAX = 'income_tax';
    /** The company pays corporate tax (France: impôt sur les sociétés, IS). */
    case CORPORATE_TAX = 'corporate_tax';
}
