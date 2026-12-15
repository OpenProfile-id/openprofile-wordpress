/* No build step. Uses the editor packages shipped with WordPress. */
(function (wp, config) {
    'use strict';
    const {createElement: el, useEffect, useRef, useState, Fragment, RawHTML} = wp.element;
    const {InspectorControls, useBlockProps} = wp.blockEditor;
    const {Button, Notice, PanelBody, SelectControl, ToggleControl, Spinner} = wp.components;
    const {__} = wp.i18n;
    const path = '/openprofile-cards/v1/preview';

    function edit({attributes: attrs, setAttributes, context, isSelected}) {
        const props = useBlockProps({className: 'opcards-edit'});
        const [text, setText] = useState('');
        const [editing, setEditing] = useState(!attrs.source && !attrs.useAuthor);
        const [preview, setPreview] = useState('');
        const [busy, setBusy] = useState(false);
        const [error, setError] = useState('');
        const request = useRef(0);
        const last = useRef('');
        const post = attrs.useAuthor ? Number(context.postId || 0) : 0;
        const source = attrs.useAuthor ? '' : attrs.source;
        const options = {theme:attrs.theme};
        Object.keys(config.fields).forEach(key => { options[key] = attrs[key]; });
        const signature = JSON.stringify([source, post, attrs.useAuthor, options]);

        function lookup(input, refresh, connect) {
            if (attrs.useAuthor && !post) {
                setPreview('');
                setError(__('The author card will appear in a post with a connected author.', 'openprofile-cards'));
                return;
            }
            const ticket = ++request.current;
            setBusy(true);
            setError('');
            wp.apiFetch({path, method:'POST', data:{input, post, options, refresh}}).then(result => {
                if (ticket !== request.current) return;
                setPreview(result.html);
                last.current = JSON.stringify([result.source, post, attrs.useAuthor, options]);
                if (connect) {
                    setEditing(false);
                    setText('');
                    setAttributes({source:result.source, useAuthor:false});
                }
            }).catch(err => {
                if (ticket !== request.current) return;
                if (!connect) setPreview('');
                setError(err.message || __('Could not load the profile.', 'openprofile-cards'));
            }).finally(() => {
                if (ticket === request.current) setBusy(false);
            });
        }
        useEffect(() => {
            if (!Number(config.enabled)) return;
            if (!source && !attrs.useAuthor) {
                setEditing(true);
                setPreview('');
                return;
            }
            if (signature !== last.current) lookup(source, false, false);
        }, [signature]);
        useEffect(() => () => { request.current++; }, []);

        const inspector = el(InspectorControls, {},
            el(PanelBody, {title:__('Profile source', 'openprofile-cards')},
                el(ToggleControl, {
                    label:__('Use the post author', 'openprofile-cards'),
                    checked: attrs.useAuthor, __nextHasNoMarginBottom:true,
                    onChange: value => {
                        request.current++;
                        last.current = '';
                        setBusy(false); setError(''); setPreview('');
                        setEditing(!value && !attrs.source);
                        setAttributes({useAuthor:value});
                    }
                }),
                !attrs.useAuthor && source && el('p', {className:'opcards-source'}, source)
            ),
            el(PanelBody, {title:__('Card design', 'openprofile-cards')},
                el(SelectControl, {
                    label:__('Design', 'openprofile-cards'), value:attrs.theme,
                    __next40pxDefaultSize:true, __nextHasNoMarginBottom:true,
                    options:config.themes.map(t => ({label:t.charAt(0).toUpperCase()+t.slice(1),value:t})),
                    onChange:theme => setAttributes({theme})
                }),
                Object.entries(config.fields).map(([key,label]) => el(ToggleControl, {
                    key, label, checked:attrs[key], __nextHasNoMarginBottom:true,
                    onChange: value => setAttributes({[key]:value})
                }))
            )
        );
        if (!Number(config.enabled)) {
            return el('div', props, el('div',{className:'opcards-setup'},
                el('strong',{},'OpenProfile'),
                el('span',{},__('Ask a site administrator to enable the connection under Settings → OpenProfile.', 'openprofile-cards')),
                config.settings && el('a',{href:config.settings,target:'_blank', rel:'noopener noreferrer'},__('Open settings', 'openprofile-cards'))
            ));
        }
        const form = !attrs.useAuthor && (editing || !source) && el('div', {className:'opcards-setup'},
            el('strong',{}, 'OpenProfile'),
            el('label',{},__('Username, ID or profile URL', 'openprofile-cards'),
                el('input',{type:'text', maxLength:400, value:text, disabled:busy, placeholder:config.origin+'/poolie',
                    onChange:event => setText(event.target.value),
                    onKeyDown:event => {
                        if (event.key === 'Enter') {
                            event.preventDefault(); event.stopPropagation();
                            if (text.trim() && !busy) lookup(text.trim(), true, true);
                        }
                    }
                })
            ),
            el('div',{className:'opcards-tools'},
                el(Button,{variant:'primary',disabled:busy || !text.trim(), onClick:()=>lookup(text.trim(),true,true)},__('Connect','openprofile-cards')),
                source && el(Button,{variant:'tertiary', onClick:()=>{setEditing(false);setError('');setText('');},disabled:busy},__('Cancel','openprofile-cards'))
            )
        );
        const tools = (isSelected || error) && !form && el('div',{className:'opcards-tools'},
            !attrs.useAuthor && el(Button,{variant:'secondary',size:'small',disabled:busy,onClick:()=>{setError('');setEditing(true);}},__('Change profile','openprofile-cards')),
            el(Button,{variant:'tertiary',size:'small',disabled:busy,onClick:()=>lookup(source,true,false)},__('Refresh','openprofile-cards'))
        );
        return el(Fragment,{}, inspector, el('div',props,
            form,
            error && el(Notice,{status:'warning',isDismissible:false},error),
            preview && el('div',{className:'opcards-live',onClick:e=>e.preventDefault()},el(RawHTML,{},preview)),
            busy && el(Spinner),
            tools
        ));
    }
    wp.blocks.registerBlockType('openprofile/card', {
        apiVersion:3, title:'OpenProfile', category:'widgets', icon:'id-alt',
        description:__('A public profile card that stays up to date.', 'openprofile-cards'),
        keywords:[__('author','openprofile-cards'),__('contact','openprofile-cards'),__('team','openprofile-cards')],
        attributes:config.attributes, usesContext:['postId','postType'],
        supports:{html:false,align:['wide','full'],spacing:{margin:true}},
        edit, save:()=>null
    });
})(window.wp,window.opCardsConfig);
