import React from 'react';

const BrandLogoMark = ({ className = 'w-8 h-8 shrink-0' }) => (
  <svg
    xmlns="http://www.w3.org/2000/svg"
    viewBox="0 0 40 40"
    fill="none"
    className={className}
    aria-hidden="true"
  >
    <rect x="13" y="5" width="5" height="4" rx="1.2" fill="#FBBF24" />
    <rect x="22" y="5" width="5" height="4" rx="1.2" fill="#FBBF24" />
    <rect x="10" y="8.5" width="20" height="12" rx="2.5" fill="#F59E0B" />
    <rect x="12.5" y="10.75" width="15" height="2" rx="1" fill="#FEF3C7" fillOpacity="0.65" />
    <rect x="4.5" y="18.5" width="4.5" height="3.5" rx="1.1" fill="#3B82F6" />
    <rect x="3" y="21.5" width="16" height="13.5" rx="2.5" fill="#1D4ED8" />
    <rect x="5.2" y="23.8" width="11.6" height="2" rx="1" fill="#93C5FD" fillOpacity="0.45" />
    <rect x="31" y="18.5" width="4.5" height="3.5" rx="1.1" fill="#38BDF8" />
    <rect x="21" y="21.5" width="16" height="13.5" rx="2.5" fill="#0284C7" />
    <rect x="23.2" y="23.8" width="11.6" height="2" rx="1" fill="#E0F2FE" fillOpacity="0.55" />
  </svg>
);

export default BrandLogoMark;
