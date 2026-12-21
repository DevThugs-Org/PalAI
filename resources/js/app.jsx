import React from 'react';
import {createRoot} from 'react-dom/client';
import Journal from './journal/Journal.jsx';

const root = document.getElementById('root');
createRoot(root).render(<Journal enabled={root.dataset.enabled === 'yes'} />);
