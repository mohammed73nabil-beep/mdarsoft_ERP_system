import React from 'react';
import JournalEntriesList from '@/Components/Accounting/JournalEntriesList';

export default function OpeningBalancesIndex(props) {
    return <JournalEntriesList {...props} openingOnly={true} />;
}
