<?php

namespace Omnistate\Model;

/** What an obligation asks the company to do by its due date. */
enum ObligationKind: string
{
    /** File a return or a form (a tax return, a declaration). */
    case DECLARATION = 'declaration';
    /** Pay (a tax, an instalment, contributions). */
    case PAYMENT = 'payment';
    /** Hold a decision of the partners (the approval of the accounts). */
    case MEETING = 'meeting';
    /** Lodge documents with a register (the annual accounts with the commercial court's registry). */
    case FILING = 'filing';
}
