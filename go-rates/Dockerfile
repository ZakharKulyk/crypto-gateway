FROM golang:1.23-alpine AS builder

WORKDIR /app

COPY go.mod go.sum ./
RUN go mod download

COPY . .

RUN CGO_ENABLED=0 GOOS=linux go build -o /go-rates-app ./cmd/server/main.go

FROM alpine:3.19

WORKDIR /app


COPY --from=builder /go-rates-app .

EXPOSE 8080

CMD ["./go-rates-app"]