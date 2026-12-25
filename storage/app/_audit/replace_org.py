# -*- coding: utf-8 -*-
import io

p = 'resources/views/public/institution.blade.php'
s = io.open(p, encoding='utf-8').read()

start_marker = '{{-- Organigramme du CSAR'
end_marker = '{{-- Cellules spécialisées'

idx_start = s.index(start_marker)
idx_end = s.index(end_marker)

new_html = '''    {{-- Organigramme du CSAR — conforme au Bilan Social 2024 --}}
    <section class="inst-section inst-section-green inst-reveal">
        <div class="container" style="max-width: 1200px;">
            <h2 class="inst-section-title">{{ __('institution.org_title') }}</h2>
            <p class="inst-section-subtitle">{{ __('institution.org_subtitle') }}</p>

            {{-- NIVEAU 1 : Conseil d'Administration --}}
            <div class="org-row org-row-center">
                <div class="org-box org-box-ca">
                    <div class="org-title">{{ __('institution.org_ca') }}</div>
                    <div class="org-sub">{{ __('institution.org_ca_desc') }}</div>
                </div>
            </div>
            <div class="org-connector-v"></div>

            {{-- NIVEAU 2 : Présidente du CA --}}
            <div class="org-row org-row-center">
                <div class="org-box org-box-pca">
                    <div class="org-title">{{ __('institution.org_pca') }}</div>
                    <div class="org-sub">{{ __('institution.org_pca_desc') }}</div>
                </div>
            </div>
            <div class="org-connector-v"></div>

            {{-- NIVEAU 3 : Directeur Général avec cabinet et organes d'aide --}}
            <div class="org-row org-row-dg">
                {{-- Cabinet du DG à gauche --}}
                <div class="org-side org-side-left">
                    <div class="org-side-title">{{ __('institution.org_cabinet_title') }}</div>
                    <div class="org-items">
                        <div class="org-item">{{ __('institution.org_cabinet_sec_part') }}</div>
                        <div class="org-item">{{ __('institution.org_cabinet_chauffeur') }}</div>
                        <div class="org-item">{{ __('institution.org_cabinet_ct') }}</div>
                    </div>
                </div>
                {{-- DG au centre --}}
                <div class="org-box org-box-dg org-box-center">
                    <div class="org-title">{{ __('institution.org_dg') }}</div>
                    <div class="org-sub">{{ __('institution.org_dg_desc') }}</div>
                </div>
                {{-- Organes d'aide à la décision à droite --}}
                <div class="org-side org-side-right">
                    <div class="org-side-title">{{ __('institution.org_aide_title') }}</div>
                    <div class="org-items">
                        <div class="org-item">{{ __('institution.org_aide_audit') }}</div>
                        <div class="org-item">{{ __('institution.org_aide_ccg') }}</div>
                    </div>
                </div>
            </div>
            <div class="org-connector-v"></div>

            {{-- NIVEAU 4 : Secrétaire Général --}}
            <div class="org-row org-row-sg">
                <div class="org-box org-box-sg org-box-center">
                    <div class="org-title">{{ __('institution.org_sg') }}</div>
                    <div class="org-sub">{{ __('institution.org_sg_desc') }}</div>
                </div>

                {{-- DIRECTIONS --}}
                <div class="org-directions">
                    {{-- Colonne gauche --}}
                    <div class="org-dir-col">
                        {{-- DTL --}}
                        <div class="org-dir org-dir-dtl">
                            <div class="org-dir-title">{{ __('institution.org_dir_dtl') }}</div>
                            <div class="org-dir-subitems">
                                <div class="org-subitem">{{ __('institution.org_div_technique') }}</div>
                                <div class="org-subitem">{{ __('institution.org_div_logistique') }}</div>
                                <div class="org-subitem">{{ __('institution.org_div_securite_alimentaire') }}</div>
                                <div class="org-subitem">{{ __('institution.org_div_resilience') }}</div>
                            </div>
                            <div class="org-subitem org-subitem-pool">{{ __('institution.org_pool_chauffeurs') }}</div>
                        </div>
                        {{-- DSAR --}}
                        <div class="org-dir org-dir-dsar">
                            <div class="org-dir-title">{{ __('institution.org_dir_dsar') }}</div>
                            <div class="org-dir-subitems">
                                <div class="org-subitem">{{ __('institution.org_div_finances') }}</div>
                                <div class="org-subitem">{{ __('institution.org_div_compta_matieres') }}</div>
                            </div>
                        </div>
                        {{-- DAF --}}
                        <div class="org-dir org-dir-daf">
                            <div class="org-dir-title">{{ __('institution.org_dir_daf') }}</div>
                            <div class="org-dir-subitems">
                                <div class="org-subitem org-subitem-bureau">{{ __('institution.org_bureau_ops_fin') }}</div>
                                <div class="org-subitem org-subitem-sub">{{ __('institution.org_bureau_marches') }}</div>
                                <div class="org-subitem org-subitem-bureau">{{ __('institution.org_bureau_ops_budg') }}</div>
                                <div class="org-subitem org-subitem-sub">{{ __('institution.org_bureau_suivi') }}</div>
                            </div>
                        </div>
                    </div>
                    {{-- Colonne droite --}}
                    <div class="org-dir-col">
                        {{-- DRH --}}
                        <div class="org-dir org-dir-drh">
                            <div class="org-dir-title">{{ __('institution.org_dir_drh') }}</div>
                            <div class="org-dir-subitems">
                                <div class="org-subitem">{{ __('institution.org_div_admin_personnel') }}</div>
                                <div class="org-subitem">{{ __('institution.org_div_gpec') }}</div>
                            </div>
                        </div>
                        {{-- AC --}}
                        <div class="org-dir org-dir-ac">
                            <div class="org-dir-title">{{ __('institution.org_dir_ac') }}</div>
                            <div class="org-dir-subitems">
                                <div class="org-subitem">{{ __('institution.org_bureau_verif') }}</div>
                                <div class="org-subitem">{{ __('institution.org_bureau_compta') }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Cellules à droite --}}
                <div class="org-cells">
                    <div class="org-cells-title">{{ __('institution.org_coord_title') }}</div>
                    <div class="org-cells-items">
                        <div class="org-cell-item">{{ __('institution.org_cell_cpm') }}</div>
                        <div class="org-cell-item">{{ __('institution.org_cell_cepse') }}</div>
                        <div class="org-cell-item">{{ __('institution.org_cell_ci') }}</div>
                        <div class="org-cell-item">{{ __('institution.org_cell_com') }}</div>
                        <div class="org-cell-item">{{ __('institution.org_cell_coop') }}</div>
                        <div class="org-cell-item">{{ __('institution.org_cell_courrier') }}</div>
                        <div class="org-cell-item">{{ __('institution.org_cell_audit') }}</div>
                    </div>
                </div>
            </div>
            <div class="org-connector-v"></div>

            {{-- Inspections régionales --}}
            <div class="org-row org-row-center">
                <div class="org-box org-box-ir">
                    <div class="org-title">{{ __('institution.org_ir_title') }}</div>
                    <div class="org-sub">{{ __('institution.org_ir_desc') }}</div>
                </div>
            </div>
            <div class="org-regions">
                {{ __('institution.org_ir_regions') }}
            </div>
        </div>
    </section>

'''
s = s[:idx_start] + new_html + s[idx_end:]
io.open(p, 'w', encoding='utf-8').write(s)
print('Organigramme HTML remplace avec succes')