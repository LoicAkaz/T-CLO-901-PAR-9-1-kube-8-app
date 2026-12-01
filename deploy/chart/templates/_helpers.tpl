{{/* Chart name */}}
{{- define "sitestock.name" -}}
{{- default .Chart.Name .Values.nameOverride | trunc 63 | trimSuffix "-" }}
{{- end }}

{{/* Fully qualified app name */}}
{{- define "sitestock.fullname" -}}
{{- if .Values.fullnameOverride }}
{{- .Values.fullnameOverride | trunc 63 | trimSuffix "-" }}
{{- else }}
{{- $name := default .Chart.Name .Values.nameOverride }}
{{- if contains $name .Release.Name }}
{{- .Release.Name | trunc 63 | trimSuffix "-" }}
{{- else }}
{{- printf "%s-%s" .Release.Name $name | trunc 63 | trimSuffix "-" }}
{{- end }}
{{- end }}
{{- end }}

{{- define "sitestock.chart" -}}
{{- printf "%s-%s" .Chart.Name .Chart.Version | replace "+" "_" | trunc 63 | trimSuffix "-" }}
{{- end }}

{{/* Common labels */}}
{{- define "sitestock.labels" -}}
helm.sh/chart: {{ include "sitestock.chart" . }}
{{ include "sitestock.selectorLabels" . }}
app.kubernetes.io/version: {{ .Chart.AppVersion | quote }}
app.kubernetes.io/managed-by: {{ .Release.Service }}
app.kubernetes.io/part-of: kube-app
{{- end }}

{{- define "sitestock.selectorLabels" -}}
app.kubernetes.io/name: {{ include "sitestock.name" . }}
app.kubernetes.io/instance: {{ .Release.Name }}
{{- end }}

{{- define "sitestock.serviceAccountName" -}}
{{- if .Values.serviceAccount.create }}
{{- default (include "sitestock.fullname" .) .Values.serviceAccount.name }}
{{- else }}
{{- default "default" .Values.serviceAccount.name }}
{{- end }}
{{- end }}

{{/* Application image reference */}}
{{- define "sitestock.image" -}}
{{- printf "%s:%s" .Values.image.repository (default .Chart.AppVersion .Values.image.tag) }}
{{- end }}

{{/* Name of the Secret holding APP_KEY / DB_PASSWORD / ... */}}
{{- define "sitestock.secretName" -}}
{{- default (printf "%s" (include "sitestock.fullname" .)) .Values.existingSecret }}
{{- end }}

{{/* Database settings (the database is deployed apart, by its own chart) */}}
{{- define "sitestock.dbHost" -}}
{{- required "database.host is required" .Values.database.host }}
{{- end }}
{{- define "sitestock.dbPort" -}}
{{- .Values.database.port }}
{{- end }}
{{- define "sitestock.dbName" -}}
{{- .Values.database.name }}
{{- end }}
{{- define "sitestock.dbUser" -}}
{{- .Values.database.username }}
{{- end }}

{{/* Public URL */}}
{{- define "sitestock.appUrl" -}}
{{- if .Values.config.appUrl }}{{ .Values.config.appUrl }}
{{- else if .Values.ingress.enabled }}{{ ternary "https" "http" .Values.ingress.tls.enabled }}://{{ .Values.ingress.host }}
{{- else }}http://localhost
{{- end }}
{{- end }}

{{/* Secure session cookie flag: explicit value wins, otherwise follow TLS */}}
{{- define "sitestock.secureCookie" -}}
{{- if ne (toString .Values.config.sessionSecureCookie) "" }}{{ .Values.config.sessionSecureCookie }}{{ else }}{{ .Values.ingress.tls.enabled | ternary "true" "false" }}{{ end }}
{{- end }}

{{/* Env vars shared by the web pods and the migration job (secrets by reference, least privilege) */}}
{{- define "sitestock.env" -}}
- name: APP_KEY
  valueFrom:
    secretKeyRef:
      name: {{ include "sitestock.secretName" . }}
      key: APP_KEY
- name: DB_PASSWORD
  valueFrom:
    secretKeyRef:
      name: {{ include "sitestock.secretName" . }}
      key: DB_PASSWORD
{{- end }}

{{/* Selector for the web pods (Deployment / Service / PDB) */}}
{{- define "sitestock.webSelectorLabels" -}}
{{ include "sitestock.selectorLabels" . }}
app.kubernetes.io/component: web
{{- end }}
