const { registerPlugin } = wp.plugins;
const { PluginDocumentSettingPanel } = wp.editPost;
const { TextControl, ToggleControl, SelectControl, Spinner, Notice } = wp.components;
const { useSelect, useDispatch } = wp.data;
const { createElement, useState, useEffect, useRef } = wp.element;

const pad2 = (n) => String(n).padStart(2, '0');

const parseSameHours = (value) => {
    const m = typeof value === 'string' && value.match(/(\d{1,2}):(\d{2})\s*-\s*(\d{1,2}):(\d{2})/);
    return m ? { open: `${pad2(m[1])}:${m[2]}`, close: `${pad2(m[3])}:${m[4]}` } : null;
};

const CoffeeShopMetaPanel = () => {
    // The script loads in every block editor, but the meta and taxonomy exist only on coffee shops.
    const isCoffeeShop = useSelect((select) =>
        select('core/editor').getCurrentPostType() === 'coffee_shop'
    );

    const meta = useSelect((select) =>
        select('core/editor').getEditedPostAttribute('meta') || {}
    );

    const { editPost } = useDispatch('core/editor');

    const neighborhoods = useSelect((select) =>
        (isCoffeeShop && select('core').getEntityRecords('taxonomy', 'neighborhood', {
            per_page: -1,
            hide_empty: false,
        })) || [],
        [isCoffeeShop]
    );

    const assignedNeighborhoods = useSelect((select) =>
        select('core/editor').getEditedPostAttribute('neighborhood') || []
    );
    const assignedNeighborhood = neighborhoods.find((term) => assignedNeighborhoods.includes(term.id));

    const neighborhoodOptions = [
        { label: 'Select a neighborhood', value: '' },
        ...neighborhoods.map((term) => ({
            label: term.name,
            value: term.slug,
        })),
    ];

    const [address, setAddress] = useState(meta._ocd_address || '');
    const [isGeocoding, setIsGeocoding] = useState(false);
    const [geocodeFailed, setGeocodeFailed] = useState(false);
    const geocodeTimer = useRef(null);
    // Each keystroke starts a new lookup id; answers from older lookups are ignored.
    const latestLookup = useRef(0);

    useEffect(() => {
        setAddress(meta._ocd_address || '');
    }, [meta._ocd_address]);

    const handleAddressChange = (value) => {
        setAddress(value);

        clearTimeout(geocodeTimer.current);
        const lookup = ++latestLookup.current;
        const isLatest = () => lookup === latestLookup.current;
        geocodeTimer.current = setTimeout(() => {
            if (value.trim().length > 5) {
                setIsGeocoding(true);

                fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(value)}`)
                    .then(res => res.json())
                    .then(data => {
                        if (!isLatest()) {
                            return;
                        }
                        if (data && data.length > 0) {
                            const result = data[0];
                            editPost({
                                meta: {
                                    _ocd_address: value,
                                    _ocd_latitude: result.lat,
                                    _ocd_longitude: result.lon,
                                }
                            });
                            setGeocodeFailed(false);
                        } else {
                            editPost({ meta: { _ocd_address: value } });
                            setGeocodeFailed(true);
                        }
                        setIsGeocoding(false);
                    })
                    .catch(() => {
                        if (!isLatest()) {
                            return;
                        }
                        editPost({ meta: { _ocd_address: value } });
                        setGeocodeFailed(true);
                        setIsGeocoding(false);
                    });
            } else {
                editPost({ meta: { _ocd_address: value } });
                setGeocodeFailed(false);
                setIsGeocoding(false);
            }
        }, 800);
    };

    const fields = [
        createElement(TextControl, {
            label: 'Address',
            value: address,
            onChange: handleAddressChange,
            help: isGeocoding ? 'Looking up coordinates…' : '',
        }),
        isGeocoding && createElement(Spinner, {}),
        !isGeocoding && geocodeFailed && createElement(Notice, {
            status: 'warning',
            isDismissible: false,
        }, "Couldn't find coordinates for this address. Check Latitude and Longitude."),
        !isGeocoding && !geocodeFailed && (meta._ocd_address || '').trim() !== '' && (!meta._ocd_latitude || !meta._ocd_longitude) && createElement(Notice, {
            status: 'warning',
            isDismissible: false,
        }, "This shop has no coordinates, so it won't appear on the map or in radius results. Set Latitude and Longitude."),

        createElement(ToggleControl, {
            label: 'WiFi Available',
            checked: meta._ocd_wifi === '1',
            onChange: (val) => editPost({ meta: { _ocd_wifi: val ? '1' : '0' } }),
        }),
        createElement(ToggleControl, {
            label: 'Drive-Thru',
            checked: meta._ocd_drive_thru === '1',
            onChange: (val) => editPost({ meta: { _ocd_drive_thru: val ? '1' : '0' } }),
        }),
        createElement(TextControl, {
            label: 'Latitude',
            value: meta._ocd_latitude || '',
            onChange: (value) => {
                editPost({ meta: { _ocd_latitude: value } });
                setGeocodeFailed(false);
            },
        }),
        createElement(TextControl, {
            label: 'Longitude',
            value: meta._ocd_longitude || '',
            onChange: (value) => {
                editPost({ meta: { _ocd_longitude: value } });
                setGeocodeFailed(false);
            },
        }),
        createElement(SelectControl, {
            label: 'Neighborhood',
            value: meta._ocd_neighborhood || (assignedNeighborhood ? assignedNeighborhood.slug : ''),
            options: neighborhoodOptions,
            onChange: (value) => {
                const term = neighborhoods.find((t) => t.slug === value);
                editPost({
                    meta: { _ocd_neighborhood: value },
                    neighborhood: term ? [term.id] : [],
                });
            },
        }),
        createElement(TextControl, {
            label: 'Website',
            value: meta._ocd_website || '',
            onChange: (value) => editPost({ meta: { _ocd_website: value } }),
        }),
    ];

    // _ocd_hours_same is "HH:MM - HH:MM", the format ocd_hours_range() reads for every day.
    const savedSame = parseSameHours(meta._ocd_hours_same);
    const [sameToggle, setSameToggle] = useState(null);
    const [sameDraft, setSameDraft] = useState({ open: '', close: '' });
    const sameOn = sameToggle === null ? !!meta._ocd_hours_same : sameToggle;
    const sameOpen = savedSame ? savedSame.open : sameDraft.open;
    const sameClose = savedSame ? savedSame.close : sameDraft.close;

    const setSameTime = (key, value) => {
        const next = { open: sameOpen, close: sameClose, [key]: value };
        setSameDraft(next);
        editPost({ meta: { _ocd_hours_same: next.open && next.close ? `${next.open} - ${next.close}` : '' } });
    };

    fields.push(
        createElement(ToggleControl, {
            label: 'Same hours every day',
            checked: sameOn,
            onChange: (val) => {
                setSameToggle(val);
                if (val) {
                    setSameDraft({ open: sameOpen, close: sameClose });
                } else {
                    editPost({ meta: { _ocd_hours_same: '' } });
                }
            },
        })
    );

    if (sameOn) {
        fields.push(
            createElement('div', { className: 'time-row' },
                createElement(TextControl, {
                    label: 'Every Day Open',
                    type: 'time',
                    value: sameOpen,
                    onChange: (value) => setSameTime('open', value),
                }),
                createElement(TextControl, {
                    label: 'Every Day Close',
                    type: 'time',
                    value: sameClose,
                    onChange: (value) => setSameTime('close', value),
                })
            )
        );
    }

    const days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    (sameOn ? [] : days).forEach((day) => {
        const openKey = `_ocd_hours_${day.toLowerCase()}_open`;
        const closeKey = `_ocd_hours_${day.toLowerCase()}_close`;

        fields.push(
            createElement('div', { className: 'time-row' },
                createElement(TextControl, {
                    label: `${day} Open`,
                    type: 'time',
                    value: meta[openKey] || '',
                    onChange: (value) => editPost({ meta: { [openKey]: value } }),
                }),
                createElement(TextControl, {
                    label: `${day} Close`,
                    type: 'time',
                    value: meta[closeKey] || '',
                    onChange: (value) => editPost({ meta: { [closeKey]: value } }),
                })
            )
        );
    });

    if (!isCoffeeShop) {
        return null;
    }

    return createElement(
        PluginDocumentSettingPanel,
        {
            name: 'coffee-shop-meta-panel',
            title: 'Coffee Shop Details',
            className: 'coffee-shop-meta-panel',
        },
        ...fields
    );
};

registerPlugin('coffee-shop-meta-panel', {
    render: CoffeeShopMetaPanel,
    icon: 'admin-site-alt3',
});
