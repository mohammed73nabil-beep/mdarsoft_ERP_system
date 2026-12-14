import React from 'react';
import JournalEntriesList from '@/Components/Accounting/JournalEntriesList';

export default function JournalsIndex(props) {
    return <JournalEntriesList {...props} openingOnly={false} />;
}
